"""Microservicio de IA de SATDE: Laravel le manda los registros de un corte y recibe riesgo,
factores SHAP y escenarios contrafactuales.

Uso:  python servicio.py          (escucha en http://127.0.0.1:5001)

Privacidad: solo recibe el código anónimo del alumno y sus datos académicos;
nunca nombres, matrículas ni variables protegidas.
"""
import hashlib
import math
import os

from flask import Flask, jsonify, request

import adaptador
import datos
from config import CARPETA_MODELOS
from explicar import CRUDAS, MARGEN, cargar_ultimo_modelo, escenarios_dice, explicar_shap

CLAVE = os.environ.get("SATDE_IA_CLAVE", "cambia-esta-clave")
PUERTO = int(os.environ.get("SATDE_IA_PUERTO", "5001"))

app = Flask(__name__)
app.json.ensure_ascii = False
app.json.mimetype = "application/json; charset=utf-8"  # para que PowerShell y otros clientes lean bien los acentos

# Se carga una sola vez al arrancar
MODELO, META = cargar_ultimo_modelo()
ENTRENAMIENTO = datos.cargar()   # fondo para SHAP y datos de referencia para DiCE
FONDO = ENTRENAMIENTO[CRUDAS]


class SinDatos(Exception):
    """El alumno todavía no tiene calificaciones con las que se pueda estimar su riesgo."""


def sigmoide(x: float) -> float:
    return 1 / (1 + math.exp(-x))


@app.before_request
def verificar_clave():
    if request.endpoint != "salud" and request.headers.get("X-Api-Key") != CLAVE:
        return jsonify(error="Clave de acceso inválida."), 401


@app.get("/salud")
def salud():
    return jsonify(estado="ok", modelo=META["version"])


@app.get("/modelo")
def modelo():
    """Datos para registrar el modelo en la tabla modelos_ia de Laravel."""
    archivo = CARPETA_MODELOS / f"satde-{META['version']}.joblib"
    m = META["metricas_prueba"]
    return jsonify(
        version=META["version"], algoritmo=META["algoritmo"], umbral=META["umbral"],
        f1=m["f1"], recall_abandono=m["recall"], auc=m["auc_roc"],
        registros_entrenamiento=META["n_alumnos"], entrenado_en=META["fecha_entrenamiento"],
        archivo=archivo.name, hash_archivo=hashlib.sha256(archivo.read_bytes()).hexdigest(),
        hiperparametros={"variables": META["variables"], "mitigacion": META.get("mitigacion")},
        equidad=META["equidad"],
    )


@app.post("/predecir")
def predecir():
    """Cuerpo esperado:
    {
      "escenarios": true,
      "alumnos": [{
        "codigo": "AN000001",
        "alumno":   {"promedio_bachillerato": 8.2, "puntaje_admision": 82, "tipo_ingreso": "Examen"},
        "actual":   {registro_academico del corte},
        "anterior": {registro del semestre anterior} | null
      }]
    }
    """
    cuerpo = request.get_json(silent=True) or {}
    alumnos = cuerpo.get("alumnos")
    if not isinstance(alumnos, list) or not alumnos:
        return jsonify(error="Envía la lista 'alumnos'."), 422
    con_escenarios = bool(cuerpo.get("escenarios", True))

    resultados, omitidos, errores = [], [], []
    for entrada in alumnos:
        codigo = entrada.get("codigo")
        try:
            resultados.append(procesar(entrada, con_escenarios))
        except SinDatos as motivo:
            omitidos.append({"codigo": codigo, "motivo": str(motivo)})
        except KeyError as campo:
            errores.append({"codigo": codigo, "error": f"Falta el campo {campo}."})
        except Exception as error:  # un alumno con datos raros no detiene a los demás
            errores.append({"codigo": codigo, "error": str(error)})

    return jsonify(modelo=META["version"], umbral=MODELO.umbral,
                   resultados=resultados, omitidos=omitidos, errores=errores)


def procesar(entrada: dict, con_escenarios: bool) -> dict:
    codigo = entrada["codigo"]
    actual = entrada["actual"]
    anterior = entrada.get("anterior")
    if adaptador.sin_evaluaciones(actual) and not anterior:
        # Ej.: alumno de nuevo ingreso en el corte 0. Sin calificaciones el modelo marcaría
        # riesgo alto a todos, así que es mejor no estimar nada todavía.
        raise SinDatos("Aún no tiene calificaciones en este corte ni semestre anterior.")
    fila = adaptador.a_modelo(entrada.get("alumno") or {}, actual, anterior)

    probabilidad = float(MODELO.predict_proba(fila)[0, 1])
    shap = explicar_shap(MODELO, fila, FONDO, top=len(CRUDAS) * 2)
    todos = shap["factores"]
    if not anterior:
        # Sin semestre anterior, sus variables son una copia del actual: no se le muestran al tutor
        todos = [f for f in todos if not f["variable"].startswith(("s1_", "cambio_"))]
    factores = [{
        "orden": i + 1,
        "variable": f["variable"],
        "etiqueta": adaptador.etiqueta(f["variable"]),
        "valor": adaptador.valor_legible(f["variable"], f["valor"]),
        "impacto": f["contribucion"],
    } for i, f in enumerate(todos[:6])]

    escenarios = []
    if con_escenarios and probabilidad >= MODELO.umbral and not adaptador.sin_evaluaciones(actual):
        escenarios = traducir_escenarios(actual, entrada.get("alumno") or {}, anterior, fila)

    return {
        "codigo": codigo,
        "probabilidad": round(probabilidad, 4),
        "en_riesgo": probabilidad >= MODELO.umbral,
        "valor_base": round(sigmoide(shap["valor_base"]), 4),  # base de SHAP como probabilidad (0–1)
        "factores": factores,
        "escenarios": escenarios,
    }


def traducir_escenarios(actual: dict, alumno: dict, anterior: dict | None, fila) -> list:
    """Escenarios de DiCE → cambios en variables de SATDE, verificados otra vez con el modelo."""
    referencia = ENTRENAMIENTO.copy()
    resultado, vistos = [], set()
    for e in escenarios_dice(MODELO, fila, referencia, cantidad=4):
        cambios_modelo = {c["variable"]: c["valor_nuevo"] for c in e["cambios"]}
        nuevo = adaptador.a_satde(actual, cambios_modelo)
        cambios = adaptador.diferencias(actual, nuevo)
        clave = tuple((c["variable"], c["valor_propuesto"]) for c in cambios)
        if not cambios or clave in vistos:
            continue
        # La probabilidad se recalcula con el registro de SATDE ya traducido
        prob = float(MODELO.predict_proba(adaptador.a_modelo(alumno, nuevo, anterior))[0, 1])
        if prob >= MODELO.umbral - MARGEN:
            continue
        vistos.add(clave)
        resultado.append({
            "titulo": adaptador.titulo(actual, nuevo),
            "probabilidad_resultante": round(prob, 4),
            "cambios": cambios,
        })
    return resultado[:3]


if __name__ == "__main__":
    print(f"SATDE IA · modelo {META['version']} · umbral {MODELO.umbral} · http://127.0.0.1:{PUERTO}")
    app.run(host="127.0.0.1", port=PUERTO)
