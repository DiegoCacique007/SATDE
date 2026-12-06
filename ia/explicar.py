"""Explicaciones por alumno: factores SHAP y escenarios contrafactuales con DiCE.

Uso:  python explicar.py        (explica 3 alumnos de riesgo alto como ejemplo)
"""
import json
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from sklearn.linear_model import LogisticRegression
from sklearn.pipeline import Pipeline

import datos
from config import (CALIFICACION_APROBATORIA, CALIFICACION_MAXIMA, CARPETA_MODELOS, ETIQUETAS, SEMILLA,
                    VARIABLES_MODELO, VARIABLES_MODIFICABLES)

# Columnas "crudas" que recibe el modelo; las derivadas se calculan dentro de ModeloSATDE
DERIVADAS = ["primera_opcion", "ingreso_otra_fase", "ingreso_cambio_carrera", "s1_tasa_aprobacion",
             "s2_tasa_aprobacion", "cambio_promedio", "cambio_aprobacion", "s2_sin_evaluaciones"]
CRUDAS = [v for v in VARIABLES_MODELO if v not in DERIVADAS] + ["modo_ingreso"]


class ModeloSATDE:
    """Envuelve el modelo entrenado: recibe datos crudos y recalcula las variables derivadas.

    Así, cuando DiCE cambia por ejemplo las materias aprobadas, la tasa de aprobación
    y el cambio entre semestres se actualizan solos y el escenario es coherente.
    """

    def __init__(self, pipeline, umbral: float):
        self.pipeline = pipeline
        self.umbral = umbral

    def _preparar(self, crudos: pd.DataFrame) -> pd.DataFrame:
        return datos.agregar_derivadas(crudos.astype(float))[VARIABLES_MODELO]

    def predict_proba(self, crudos: pd.DataFrame) -> np.ndarray:
        return self.pipeline.predict_proba(self._preparar(crudos))

    def predict(self, crudos: pd.DataFrame) -> np.ndarray:
        return (self.predict_proba(crudos)[:, 1] >= self.umbral).astype(int)


def cargar_ultimo_modelo() -> tuple[ModeloSATDE, dict]:
    archivos = sorted(CARPETA_MODELOS.glob("satde-*.joblib"))
    if not archivos:
        raise FileNotFoundError("No hay modelos. Corre primero: python entrenar.py")
    ruta = archivos[-1]
    meta = json.loads(ruta.with_suffix(".json").read_text(encoding="utf-8"))
    return ModeloSATDE(joblib.load(ruta), meta["umbral"]), meta


# ----------------------------------------------------------------------------- SHAP

def explicar_shap(modelo: ModeloSATDE, fila: pd.DataFrame, fondo: pd.DataFrame, top: int = 6) -> dict:
    """Valores SHAP exactos para regresión logística (escala log-odds).

    Para un modelo lineal con variables independientes, SHAP tiene solución cerrada:
    contribución_i = w_i · (z_i − promedio de z_i en los datos de fondo),
    que es lo mismo que calcula shap.LinearExplainer.
    """
    pipe = modelo.pipeline
    if not (isinstance(pipe, Pipeline) and isinstance(pipe.steps[-1][1], LogisticRegression)):
        raise TypeError("explicar_shap está implementado para regresión logística; "
                        "para árboles usa shap.TreeExplainer.")
    escala, logistica = pipe[:-1], pipe.steps[-1][1]
    pesos = logistica.coef_[0]

    z_alumno = escala.transform(modelo._preparar(fila))[0]
    z_fondo = escala.transform(modelo._preparar(fondo)).mean(axis=0)
    contribuciones = pesos * (z_alumno - z_fondo)
    valor_base = float(logistica.intercept_[0] + pesos @ z_fondo)

    valores = modelo._preparar(fila).iloc[0]
    orden = np.argsort(-np.abs(contribuciones))[:top]
    factores = [{
        "orden": i + 1,
        "variable": VARIABLES_MODELO[j],
        "etiqueta": ETIQUETAS.get(VARIABLES_MODELO[j], VARIABLES_MODELO[j]),
        "valor": round(float(valores.iloc[j]), 2),
        "contribucion": round(float(contribuciones[j]), 4),
        "direccion": "sube" if contribuciones[j] > 0 else "baja",
    } for i, j in enumerate(orden)]

    return {"valor_base": round(valor_base, 4), "factores": factores}


# ----------------------------------------------------------------------------- DiCE

def rangos_permitidos(alumno: pd.Series) -> dict:
    """Solo cambios realistas y hacia mejor: nada puede empeorar ni salirse de lo posible."""
    inscritas = float(alumno["s2_inscritas"])
    return {
        "colegiatura_al_corriente": [float(alumno["colegiatura_al_corriente"]), 1.0],
        "adeudo": [0.0, float(alumno["adeudo"])],
        "becado": [float(alumno["becado"]), 1.0],
        "s2_aprobadas": [float(alumno["s2_aprobadas"]), inscritas],
        "s2_evaluaciones": [float(alumno["s2_evaluaciones"]), max(float(alumno["s2_evaluaciones"]), inscritas * 2)],
        "s2_promedio": [float(alumno["s2_promedio"]), float(CALIFICACION_MAXIMA)],
    }


def escenarios_dice(modelo: ModeloSATDE, fila: pd.DataFrame, entrenamiento: pd.DataFrame,
                    cantidad: int = 3) -> list:
    """Escenarios contrafactuales: qué cambios llevarían al alumno por debajo del umbral de riesgo."""
    import dice_ml

    alumno = fila.iloc[0]
    if float(alumno["s2_inscritas"]) == 0:
        return []  # sin materias inscritas no hay nada académico que simular

    datos_dice = dice_ml.Data(dataframe=entrenamiento[CRUDAS + ["desercion"]],
                              continuous_features=CRUDAS, outcome_name="desercion")
    explicador = dice_ml.Dice(datos_dice, dice_ml.Model(model=modelo, backend="sklearn"), method="random")

    resultado = explicador.generate_counterfactuals(
        fila[CRUDAS], total_CFs=cantidad * 3, desired_class=0,
        features_to_vary=VARIABLES_MODIFICABLES,
                permitted_range={v: r for v, r in rangos_permitidos(alumno).items() if v in VARIABLES_MODIFICABLES},
        stopping_threshold=modelo.umbral, random_seed=SEMILLA,
    )
    candidatos = resultado.cf_examples_list[0].final_cfs_df
    if candidatos is None or candidatos.empty:
        return []
    return depurar_escenarios(modelo, fila, candidatos[CRUDAS], cantidad)


PASOS = {"s2_aprobadas": 1, "s2_evaluaciones": 1, "s2_promedio": 0.5}
MARGEN = 0.02  # el escenario debe quedar al menos 2 puntos debajo del umbral, para que se note


def minimizar(modelo: ModeloSATDE, actual: pd.Series, cf: pd.Series) -> pd.Series:
    """Recorta el escenario a lo mínimo necesario para quedar debajo del umbral.

    1) Quita los cambios que no hacen falta (los regresa a su valor actual).
    2) Reduce cada cambio numérico paso a paso mientras el alumno siga debajo del umbral.
    """
    def bajo_umbral(candidato: pd.Series) -> bool:
        return modelo.predict_proba(coherente(candidato).to_frame().T)[0, 1] < modelo.umbral - MARGEN

    # Primero se intenta quitar los cambios académicos, que son los más difíciles de lograr
    for v in sorted(VARIABLES_MODIFICABLES, key=lambda v: v in PASOS, reverse=True):
        if not np.isclose(cf[v], actual[v]):
            prueba = cf.copy()
            prueba[v] = actual[v]
            if bajo_umbral(prueba):
                cf = prueba

    for v, paso in PASOS.items():
        while cf[v] - paso >= actual[v] - 1e-9:
            prueba = cf.copy()
            prueba[v] = round(cf[v] - paso, 1)
            if not bajo_umbral(prueba):
                break
            cf = prueba
    cf = coherente(cf)
    cf["probabilidad"] = modelo.predict_proba(cf[CRUDAS].to_frame().T)[0, 1]
    return cf


def coherente(cf: pd.Series) -> pd.Series:
    """No se aprueba sin presentar evaluaciones ni con promedio reprobatorio."""
    cf = cf[CRUDAS].astype(float).copy()
    cf["s2_evaluaciones"] = max(cf["s2_evaluaciones"], cf["s2_aprobadas"])
    if cf["s2_aprobadas"] > 0:
        cf["s2_promedio"] = max(cf["s2_promedio"], CALIFICACION_APROBATORIA)
    return cf


def depurar_escenarios(modelo: ModeloSATDE, fila: pd.DataFrame, candidatos: pd.DataFrame, cantidad: int) -> list:
    """Redondea, recalcula la probabilidad con el modelo real y deja los escenarios más sencillos."""
    actual = fila[CRUDAS].iloc[0].astype(float)
    candidatos = candidatos.astype(float).copy()
    for v in ["s2_aprobadas", "s2_evaluaciones", "adeudo", "becado", "colegiatura_al_corriente"]:
        candidatos[v] = candidatos[v].round()
    candidatos["s2_promedio"] = candidatos["s2_promedio"].round(1)
    # Un cambio de promedio menor a medio punto no es un cambio real: se deja igual
    sin_cambio = (candidatos["s2_promedio"] - actual["s2_promedio"]).abs() < 0.5
    candidatos.loc[sin_cambio, "s2_promedio"] = actual["s2_promedio"]
    # Coherencia: no se aprueba sin presentar evaluaciones ni con promedio reprobatorio
    candidatos["s2_evaluaciones"] = candidatos[["s2_evaluaciones", "s2_aprobadas"]].max(axis=1)
    aprueba = candidatos["s2_aprobadas"] > 0
    candidatos.loc[aprueba, "s2_promedio"] = candidatos.loc[aprueba, "s2_promedio"].clip(lower=CALIFICACION_APROBATORIA)

    candidatos["probabilidad"] = modelo.predict_proba(candidatos[CRUDAS])[:, 1]
    candidatos = candidatos[candidatos["probabilidad"] < modelo.umbral - MARGEN]

    escenarios, vistos = [], set()
    for _, cf in candidatos.iterrows():
        cf = minimizar(modelo, actual, cf[CRUDAS].copy())
        cambios = [{
            "variable": v,
            "etiqueta": ETIQUETAS.get(v, v),
            "valor_actual": round(float(actual[v]), 2),
            "valor_nuevo": round(float(cf[v]), 2),
        } for v in VARIABLES_MODIFICABLES if not np.isclose(cf[v], actual[v])]
        # Dos escenarios que solo difieren en décimas de promedio se consideran el mismo
        clave = tuple((c["variable"], round(c["valor_nuevo"])) for c in cambios)
        if cambios and clave not in vistos:
            vistos.add(clave)
            escenarios.append({"probabilidad_nueva": round(float(cf["probabilidad"]), 4), "cambios": cambios})

    escenarios.sort(key=lambda e: (len(e["cambios"]), e["probabilidad_nueva"]))
    return escenarios[:cantidad]


# ----------------------------------------------------------------------------- todo junto

def explicar_alumno(modelo: ModeloSATDE, fila: pd.DataFrame, entrenamiento: pd.DataFrame) -> dict:
    probabilidad = float(modelo.predict_proba(fila[CRUDAS])[0, 1])
    resultado = {
        "probabilidad": round(probabilidad, 4),
        "en_riesgo": probabilidad >= modelo.umbral,
        **explicar_shap(modelo, fila[CRUDAS], entrenamiento[CRUDAS]),
        "escenarios": [],
    }
    if resultado["en_riesgo"]:
        try:
            resultado["escenarios"] = escenarios_dice(modelo, fila, entrenamiento)
        except ImportError:
            print("Aviso: dice-ml no está instalado; se omiten los escenarios.")
        except Exception as error:  # DiCE a veces no encuentra escenarios dentro de los rangos
            print(f"Aviso: DiCE no generó escenarios ({error}).")
    return resultado


def imprimir(codigo: str, r: dict, umbral: float):
    print(f"\n{'=' * 70}\nAlumno {codigo}: riesgo {r['probabilidad']:.0%} (umbral {umbral:.0%})")
    print("  ¿Por qué? (contribución en log-odds; + sube el riesgo, − lo baja)")
    for f in r["factores"]:
        signo = "▲" if f["direccion"] == "sube" else "▼"
        print(f"    {signo} {f['contribucion']:+.2f}  {f['etiqueta']}: {f['valor']}")
    if r["escenarios"]:
        print("  ¿Qué pasaría si…?")
        for e in r["escenarios"]:
            cambios = "; ".join(f"{c['etiqueta']}: {c['valor_actual']} → {c['valor_nuevo']}" for c in e["cambios"])
            print(f"    → {e['probabilidad_nueva']:.0%}  si {cambios}")
    elif r["en_riesgo"]:
        print("  Sin escenarios: no hay cambios realistas que bajen el riesgo del umbral.")


def main():
    modelo, meta = cargar_ultimo_modelo()
    df = datos.cargar()
    print(f"Modelo {meta['version']} ({meta['algoritmo']}), umbral {modelo.umbral}")

    df["probabilidad"] = modelo.predict_proba(df[CRUDAS])[:, 1]
    # Ejemplos: alumnos en riesgo que sí tienen materias inscritas en el 2.º semestre
    en_riesgo = df[(df["probabilidad"] >= modelo.umbral) & (df["s2_inscritas"] > 0)]
    ejemplos = en_riesgo.sample(min(3, len(en_riesgo)), random_state=SEMILLA)

    salida = {}
    for indice, _ in ejemplos.iterrows():
        r = explicar_alumno(modelo, df.loc[[indice]], df)
        imprimir(f"#{indice}", r, modelo.umbral)
        salida[f"alumno_{indice}"] = r

    archivo = CARPETA_MODELOS / "ejemplo_explicaciones.json"
    archivo.write_text(json.dumps(salida, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"\nGuardado: {Path(archivo).relative_to(CARPETA_MODELOS.parent)}")


if __name__ == "__main__":
    main()
