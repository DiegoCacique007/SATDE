"""Entrena y compara modelos de deserción, corrige la brecha de equidad y guarda el modelo final.

Uso:  python entrenar.py
"""
import hashlib
import json
from datetime import datetime

import joblib
import numpy as np
import pandas as pd
from sklearn.base import clone
from sklearn.ensemble import RandomForestClassifier
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import (average_precision_score, confusion_matrix, f1_score, fbeta_score,
                             make_scorer, precision_score, recall_score, roc_auc_score)
from sklearn.model_selection import StratifiedKFold, cross_validate, train_test_split
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import StandardScaler

import datos
from config import (ARCHIVO_DATASET, CARPETA_MODELOS, ITERACIONES_MITIGACION, LIMITE_EQUIDAD,
                    REPETICIONES_BOOTSTRAP, SEMILLA, VARIABLE_A_MITIGAR, VARIABLES_MODELO,
                    VARIABLES_PROTEGIDAS)

F2 = make_scorer(fbeta_score, beta=2)  # F2 pesa más el recall: perder a un alumno en riesgo cuesta más


# ----------------------------------------------------------------------------- modelos

def candidatos(proporcion_positivos: float) -> dict:
    modelos = {

        "regresion_logistica": Pipeline([
            ("escala", StandardScaler()),
            ("modelo", LogisticRegression(class_weight="balanced", max_iter=2000, random_state=SEMILLA)),
        ]),
        "random_forest": RandomForestClassifier(
            n_estimators=400, min_samples_leaf=3, class_weight="balanced_subsample",
            n_jobs=-1, random_state=SEMILLA),
    }
    try:
        from xgboost import XGBClassifier
        modelos["xgboost"] = XGBClassifier(
            n_estimators=400, max_depth=4, learning_rate=0.05, subsample=0.9, colsample_bytree=0.9,
            scale_pos_weight=(1 - proporcion_positivos) / proporcion_positivos,
            eval_metric="logloss", random_state=SEMILLA, n_jobs=-1)
    except ImportError:
        print("Aviso: xgboost no está instalado; se compara sin él.")
    return modelos


def ajustar(modelo, X, y, pesos=None):
    """Entrena pasando los pesos al paso final (sirve igual para Pipeline o modelo suelto)."""
    if pesos is None:
        return modelo.fit(X, y)
    if isinstance(modelo, Pipeline):
        return modelo.fit(X, y, **{f"{modelo.steps[-1][0]}__sample_weight": pesos})
    return modelo.fit(X, y, sample_weight=pesos)


def predecir_oof(modelo, X, y, pesos, cv) -> np.ndarray:
    """Probabilidades fuera de muestra (cada alumno se predice con un modelo que no lo vio)."""
    prob = np.zeros(len(y))
    for ent, val in cv.split(X, y):

        m = ajustar(clone(modelo), X.iloc[ent], y[ent], None if pesos is None else pesos[ent])
        prob[val] = m.predict_proba(X.iloc[val])[:, 1]
    return prob


def mejor_umbral(y, probabilidades, precision_minima=0.50) -> float:
    """Umbral que maximiza F2 sin bajar de cierta precisión (para no saturar a los tutores de falsas alarmas)."""
    mejor, mejor_f2 = 0.50, -1.0
    for u in np.arange(0.20, 0.81, 0.01):
        pred = probabilidades >= u
        if pred.sum() == 0 or precision_score(y, pred) < precision_minima:
            continue
        f2 = fbeta_score(y, pred, beta=2)
        if f2 > mejor_f2:
            mejor, mejor_f2 = u, f2
    return float(round(mejor, 2))


def metricas(y, probabilidades, umbral) -> dict:
    pred = (probabilidades >= umbral).astype(int)
    tn, fp, fn, tp = confusion_matrix(y, pred).ravel()
    return {
        "recall": round(recall_score(y, pred), 4),
        "precision": round(precision_score(y, pred), 4),
        "f1": round(f1_score(y, pred), 4),
        "f2": round(fbeta_score(y, pred, beta=2), 4),
        "auc_roc": round(roc_auc_score(y, probabilidades), 4),
        "auc_pr": round(average_precision_score(y, probabilidades), 4),
        "matriz_confusion": {"vn": int(tn), "fp": int(fp), "fn": int(fn), "vp": int(tp)},
    }



# ----------------------------------------------------------------------------- equidad

def grupos_protegidos(df: pd.DataFrame) -> dict:
    """Etiquetas legibles para cada variable protegida (codificación del dataset de UCI)."""
    return {
        "genero": df["genero"].map({1: "hombre", 0: "mujer"}).to_numpy(),
        "edad_ingreso": pd.cut(df["edad_ingreso"], [0, 20, 25, 200], labels=["≤20", "21-25", ">25"]).astype(str).to_numpy(),
        "estado_civil": np.where(df["estado_civil"] == 1, "soltero", "otro"),
        "foraneo": df["foraneo"].map({1: "foráneo", 0: "local"}).to_numpy(),
    }


def recall_por_grupo(y, pred, etiquetas, minimo=10) -> dict:
    resultado = {}
    for grupo in sorted(set(etiquetas)):
        m = etiquetas == grupo
        if y[m].sum() >= minimo:  # con muy pocos desertores el recall no es confiable
            resultado[grupo] = recall_score(y[m], pred[m])
    return resultado


def brecha(recalls: dict) -> float:
    return max(recalls.values()) - min(recalls.values()) if len(recalls) > 1 else 0.0


def intervalo_bootstrap(y, pred, etiquetas, repeticiones=REPETICIONES_BOOTSTRAP) -> list:
    """Intervalo de confianza del 95 % de la brecha de recall (remuestreo con reemplazo)."""
    rng = np.random.default_rng(SEMILLA)
    brechas = []
    for _ in range(repeticiones):
        i = rng.integers(0, len(y), len(y))
        brechas.append(brecha(recall_por_grupo(y[i], pred[i], etiquetas[i], minimo=5)))

    return [round(float(np.percentile(brechas, 2.5)), 4), round(float(np.percentile(brechas, 97.5)), 4)]


def auditar_equidad(df_prot, y, pred) -> dict:
    resultado = {}
    for variable, etiquetas in grupos_protegidos(df_prot).items():
        recalls = recall_por_grupo(y, pred, etiquetas)
        dif = round(brecha(recalls), 4)
        resultado[variable] = {
            "grupos": {g: {"n": int((etiquetas == g).sum()), "recall": round(r, 4)} for g, r in recalls.items()},
            "diferencia_recall": dif,
            "ic95": intervalo_bootstrap(y, pred, etiquetas),
            "cumple": dif <= LIMITE_EQUIDAD,
        }
    return resultado


def calcular_factores(modelo, X, y, etiquetas, cv) -> dict:
    """Reponderación guiada por la auditoría (solo con datos de entrenamiento).

    En cada vuelta se mide el recall fuera de muestra por grupo y se aumenta el peso de
    los desertores de los grupos que el modelo detecta peor. La variable protegida solo
    sirve para calcular estos pesos; el modelo nunca la recibe como dato de entrada.
    """
    factores = {g: 1.0 for g in sorted(set(etiquetas))}
    for vuelta in range(1, ITERACIONES_MITIGACION + 1):
        pesos = pesos_desde_factores(y, etiquetas, factores)
        prob = predecir_oof(modelo, X, y, pesos, cv)
        pred = (prob >= mejor_umbral(y, prob)).astype(int)
        recalls = recall_por_grupo(y, pred, etiquetas)
        print(f"  vuelta {vuelta}: brecha={brecha(recalls):.3f}  " +
              "  ".join(f"{g}={r:.3f}" for g, r in recalls.items()))

        if brecha(recalls) <= LIMITE_EQUIDAD / 2:
            break
        objetivo = max(recalls.values())
        for g, r in recalls.items():
            factores[g] *= min(objetivo / max(r, 0.01), 1.5)  # ajuste gradual, máximo 50 % por vuelta
    return {g: round(f, 4) for g, f in factores.items()}


def pesos_desde_factores(y, etiquetas, factores) -> np.ndarray:
    pesos = np.ones(len(y))
    for g, f in factores.items():
        pesos[(etiquetas == g) & (y == 1)] = f
    return pesos / pesos.mean()


def imprimir_equidad(equidad: dict):
    for variable, e in equidad.items():
        estado = "OK" if e["cumple"] else "REVISAR"
        grupos = "  ".join(f"{g}={v['recall']:.3f}" for g, v in e["grupos"].items())
        print(f"  {variable:14s} {e['diferencia_recall']:.3f}  IC95 {e['ic95']}  {estado:7s}  {grupos}")


# ----------------------------------------------------------------------------- principal

def huella_dataset() -> str:
    return hashlib.sha256(ARCHIVO_DATASET.read_bytes()).hexdigest()


def evaluar(modelo, X_ent, y_ent, X_pru, y_pru, prot_pru, cv, pesos=None):
    umbral = mejor_umbral(y_ent, predecir_oof(modelo, X_ent, y_ent, pesos, cv))
    m = ajustar(clone(modelo), X_ent, y_ent, pesos)
    prob = m.predict_proba(X_pru)[:, 1]

    return umbral, metricas(y_pru, prob, umbral), auditar_equidad(prot_pru, y_pru, (prob >= umbral).astype(int))


def main():
    df = datos.cargar()
    X, y = df[VARIABLES_MODELO], df["desercion"].to_numpy()
    print(f"Dataset: {len(df)} alumnos, {y.mean():.1%} desertaron\n")

    X_ent, X_pru, y_ent, y_pru, idx_ent, idx_pru = train_test_split(
        X, y, df.index, test_size=0.2, stratify=y, random_state=SEMILLA)
    prot_ent, prot_pru = df.loc[idx_ent, VARIABLES_PROTEGIDAS], df.loc[idx_pru, VARIABLES_PROTEGIDAS]

    # 1. Comparación de algoritmos
    cv = StratifiedKFold(n_splits=5, shuffle=True, random_state=SEMILLA)
    comparacion = {}
    modelos = candidatos(y_ent.mean())
    for nombre, modelo in modelos.items():
        r = cross_validate(modelo, X_ent, y_ent, cv=cv, n_jobs=-1,
                           scoring={"recall": "recall", "f1": "f1", "f2": F2, "auc": "roc_auc"})
        comparacion[nombre] = {m: round(float(r[f"test_{m}"].mean()), 4) for m in ("recall", "f1", "f2", "auc")}
        print(f"{nombre:22s} " + "  ".join(f"{m}={v:.3f}" for m, v in comparacion[nombre].items()))

    elegido = max(comparacion, key=lambda n: (comparacion[n]["f2"], comparacion[n]["auc"]))
    base = modelos[elegido]
    print(f"\nModelo elegido: {elegido}")

    # 2. Sin mitigación
    umbral_0, res_0, eq_0 = evaluar(base, X_ent, y_ent, X_pru, y_pru, prot_pru, cv)
    print(f"\n=== SIN MITIGACIÓN (umbral {umbral_0}) ===")
    print("  " + "  ".join(f"{m}={v}" for m, v in res_0.items() if m != "matriz_confusion"))
    imprimir_equidad(eq_0)


    # 3. Con mitigación por reponderación
    factores = None
    umbral, resultados, equidad = umbral_0, res_0, eq_0
    if VARIABLE_A_MITIGAR:
        print(f"\nReponderando por '{VARIABLE_A_MITIGAR}' (solo con datos de entrenamiento):")
        etiq_ent = grupos_protegidos(prot_ent)[VARIABLE_A_MITIGAR]
        factores = calcular_factores(base, X_ent, y_ent, etiq_ent, cv)
        print(f"  factores de peso para desertores: {factores}")

        pesos_ent = pesos_desde_factores(y_ent, etiq_ent, factores)
        umbral, resultados, equidad = evaluar(base, X_ent, y_ent, X_pru, y_pru, prot_pru, cv, pesos_ent)
        print(f"\n=== CON MITIGACIÓN (umbral {umbral}) ===")
        print("  " + "  ".join(f"{m}={v}" for m, v in resultados.items() if m != "matriz_confusion"))
        print(f"  matriz_confusion: {resultados['matriz_confusion']}")
        imprimir_equidad(equidad)

    # 4. Modelo final con todos los datos (mismos factores de peso)
    pesos_todos = None
    if factores:
        etiq_todos = grupos_protegidos(df[VARIABLES_PROTEGIDAS])[VARIABLE_A_MITIGAR]
        pesos_todos = pesos_desde_factores(y, etiq_todos, factores)
    modelo_final = ajustar(clone(base), X, y, pesos_todos)

    version = datetime.now().strftime("%Y%m%d-%H%M")
    CARPETA_MODELOS.mkdir(exist_ok=True)
    joblib.dump(modelo_final, CARPETA_MODELOS / f"satde-{version}.joblib")
    metadatos = {
        "version": version,
        "algoritmo": elegido,
        "fecha_entrenamiento": datetime.now().isoformat(timespec="seconds"),
        "dataset": "UCI 697 - Predict Students' Dropout and Academic Success",
        "dataset_sha256": huella_dataset(),

        "n_alumnos": int(len(df)),
        "variables": VARIABLES_MODELO,
        "umbral": umbral,
        "comparacion_cv": comparacion,
        "sin_mitigacion": {"umbral": umbral_0, "metricas_prueba": res_0, "equidad": eq_0},
        "mitigacion": {"variable": VARIABLE_A_MITIGAR, "metodo": "reponderacion guiada por auditoria",
                       "factores": factores} if factores else None,
        "metricas_prueba": resultados,
        "equidad": equidad,
    }
    (CARPETA_MODELOS / f"satde-{version}.json").write_text(
        json.dumps(metadatos, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"\nGuardado: modelos/satde-{version}.joblib y .json")


if __name__ == "__main__":
    main()
