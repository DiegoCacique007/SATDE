"""Traduce entre los registros de SATDE (formato TESVB) y las variables del modelo (formato UCI).

Es un puente para el piloto: el modelo se entrenó con el dataset público de UCI. Cuando el
TESVB entregue históricos con desenlace, se reentrena directamente con las variables de SATDE
y este archivo deja de ser necesario.
"""
import pandas as pd

from explicar import CRUDAS

ESCALA_PROMEDIO = 2        # SATDE 0–10   →  UCI 0–20
ESCALA_BACHILLERATO = 20   # SATDE 0–10   →  UCI 0–200
ESCALA_ADMISION = 2        # SATDE 0–100  →  UCI 0–200
BACHILLERATO_DEFECTO = 8.0   # se usan solo si el alumno no tiene el dato
ADMISION_DEFECTO = 65
PALABRAS_CAMBIO = ("cambio", "traslado", "revalid", "equivalen")
MODO_CAMBIO, MODO_GENERAL = 43, 1


def _semestre(registro: dict) -> dict:
    inscritas = int(registro.get("materias_inscritas") or 0)
    aprobadas = int(registro.get("materias_aprobadas") or 0)
    reprobadas = int(registro.get("materias_reprobadas") or 0)
    promedio = registro.get("promedio_general")
    return {
        "inscritas": inscritas,
        "evaluaciones": aprobadas + reprobadas,
        "aprobadas": aprobadas,
        # En UCI el promedio es solo de lo aprobado y vale 0 si no aprobó nada
        "promedio": float(promedio) * ESCALA_PROMEDIO if promedio is not None and aprobadas > 0 else 0.0,
        "sin_evaluar": max(inscritas - aprobadas - reprobadas, 0),
    }


def sin_evaluaciones(registro: dict) -> bool:
    """Corte sin calificaciones todavía (por ejemplo, el corte 0 al inicio del semestre)."""
    return int(registro.get("materias_aprobadas") or 0) + int(registro.get("materias_reprobadas") or 0) == 0


def a_modelo(alumno: dict, actual: dict, anterior: dict | None) -> pd.DataFrame:
    """Registro de SATDE → una fila con las columnas crudas del modelo."""
    if sin_evaluaciones(actual) and anterior:
        actual = {**anterior, "adeudo_colegiatura": actual.get("adeudo_colegiatura"), "beca": actual.get("beca")}
    s2 = _semestre(actual)
    s1 = _semestre(anterior) if anterior else s2  # sin semestre anterior, el cambio entre semestres es 0

    adeudo = int(bool(actual.get("adeudo_colegiatura")))
    tipo = str(alumno.get("tipo_ingreso") or "").lower()
    primera_opcion = alumno.get("primera_opcion")

    fila = {
        "calificacion_admision": float(alumno.get("puntaje_admision") or ADMISION_DEFECTO) * ESCALA_ADMISION,
        "bachillerato_promedio": float(alumno.get("promedio_bachillerato") or BACHILLERATO_DEFECTO) * ESCALA_BACHILLERATO,
        "turno_diurno": 1,
        "adeudo": adeudo,
        "colegiatura_al_corriente": 1 - adeudo,
        "becado": int(bool(actual.get("beca"))),
        "orden_solicitud": 1 if primera_opcion in (None, True, 1, "1") else 2,
        "modo_ingreso": MODO_CAMBIO if any(p in tipo for p in PALABRAS_CAMBIO) else MODO_GENERAL,
    }
    for prefijo, s in (("s1", s1), ("s2", s2)):
        for clave, valor in s.items():
            fila[f"{prefijo}_{clave}"] = valor
    return pd.DataFrame([fila])[CRUDAS].astype(float)


# ----------------------------------------------------------------------------- factores para el tutor

ETIQUETAS_SATDE = {
    "calificacion_admision": "Puntaje de admisión",
    "bachillerato_promedio": "Promedio de bachillerato",
    "turno_diurno": "Turno",
    "adeudo": "Adeudo de colegiatura",
    "colegiatura_al_corriente": "Colegiatura al corriente",
    "becado": "Beca",
    "orden_solicitud": "Lugar de la carrera en su solicitud",
    "primera_opcion": "La carrera fue su primera opción",
    "ingreso_otra_fase": "Ingresó en una fase posterior",
    "ingreso_cambio_carrera": "Viene de otra carrera o institución",
    "cambio_promedio": "Cambio de promedio respecto al semestre anterior",
    "cambio_aprobacion": "Cambio en la proporción aprobada",
    "s2_sin_evaluaciones": "Inscrito sin calificaciones registradas",
}
NOMBRES_SEMESTRE = {
    "inscritas": "Materias inscritas", "evaluaciones": "Materias evaluadas", "aprobadas": "Materias aprobadas",
    "promedio": "Promedio", "sin_evaluar": "Materias sin calificar", "tasa_aprobacion": "Proporción aprobada",
}


def etiqueta(variable: str) -> str:
    if variable in ETIQUETAS_SATDE:
        return ETIQUETAS_SATDE[variable]
    prefijo, _, resto = variable.partition("_")
    cuando = {"s1": "semestre anterior", "s2": "semestre actual"}.get(prefijo)
    return f"{NOMBRES_SEMESTRE.get(resto, resto)} ({cuando})" if cuando else variable


def valor_legible(variable: str, valor: float) -> str:
    """Muestra el valor en la escala de SATDE (promedios de 0 a 10, proporciones en %)."""
    if variable.endswith("tasa_aprobacion") or variable == "cambio_aprobacion":
        return f"{valor * 100:.0f} %"
    if variable.endswith("_promedio") and variable.startswith("s"):
        return f"{valor / ESCALA_PROMEDIO:.1f}"
    if variable == "cambio_promedio":
        return f"{valor / ESCALA_PROMEDIO:+.1f}"
    if variable == "bachillerato_promedio":
        return f"{valor / ESCALA_BACHILLERATO:.1f}"
    if variable == "calificacion_admision":
        return f"{valor / ESCALA_ADMISION:.0f}"
    if variable in ("adeudo", "becado", "colegiatura_al_corriente", "primera_opcion", "ingreso_otra_fase",
                    "ingreso_cambio_carrera", "s2_sin_evaluaciones"):
        return "Sí" if valor >= 0.5 else "No"
    if variable == "turno_diurno":
        return "Diurno" if valor >= 0.5 else "Vespertino"
    return f"{valor:g}"


# ----------------------------------------------------------------------------- escenarios en términos de SATDE

def a_satde(actual: dict, cambios_modelo: dict) -> dict:
    """Cambios del modelo (s2_aprobadas, becado…) → registro de SATDE con los valores propuestos."""
    nuevo = dict(actual)
    if cambios_modelo.get("adeudo") == 0 or cambios_modelo.get("colegiatura_al_corriente") == 1:
        nuevo["adeudo_colegiatura"] = 0
        nuevo["meses_adeudo"] = 0
    if cambios_modelo.get("becado") == 1:
        nuevo["beca"] = 1
    if "s2_aprobadas" in cambios_modelo:
        extra = int(cambios_modelo["s2_aprobadas"]) - int(actual.get("materias_aprobadas") or 0)
        if extra > 0:  # aprobar más = recuperar materias reprobadas o pendientes
            nuevo["materias_aprobadas"] = int(actual.get("materias_aprobadas") or 0) + extra
            nuevo["materias_reprobadas"] = max(int(actual.get("materias_reprobadas") or 0) - extra, 0)
    if "s2_promedio" in cambios_modelo:
        nuevo["promedio_general"] = round(float(cambios_modelo["s2_promedio"]) / ESCALA_PROMEDIO, 1)
    return nuevo


VARIABLES_SATDE = ["adeudo_colegiatura", "beca", "materias_aprobadas", "materias_reprobadas", "promedio_general"]


def diferencias(actual: dict, nuevo: dict) -> list:
    cambios = []
    for v in VARIABLES_SATDE:
        antes, despues = actual.get(v), nuevo.get(v)
        if antes is None and despues is None:
            continue
        if float(antes or 0) != float(despues or 0):
            cambios.append({"variable": v, "valor_actual": _texto(v, antes), "valor_propuesto": _texto(v, despues)})
    return cambios


def _texto(variable: str, valor) -> str:
    if variable in ("adeudo_colegiatura", "beca"):
        return "Sí" if valor else "No"
    if variable == "promedio_general":
        return "—" if valor is None else f"{float(valor):.1f}"
    return str(int(valor or 0))


def titulo(actual: dict, nuevo: dict) -> str:
    """Frase corta para el tutor, por ejemplo: 'Regularizar la colegiatura y aprobar 2 materias más'."""
    partes = []
    if actual.get("adeudo_colegiatura") and not nuevo.get("adeudo_colegiatura"):
        partes.append("regularizar la colegiatura")
    if not actual.get("beca") and nuevo.get("beca"):
        partes.append("obtener una beca")
    extra = int(nuevo.get("materias_aprobadas") or 0) - int(actual.get("materias_aprobadas") or 0)
    if extra > 0:
        partes.append(f"aprobar {extra} materia{'s' if extra > 1 else ''} más")
    if nuevo.get("promedio_general") is not None and float(nuevo["promedio_general"]) > float(actual.get("promedio_general") or 0):
        partes.append(f"llegar a promedio {float(nuevo['promedio_general']):.1f}")
    if not partes:
        return "Sin cambios"
    texto = partes[0] if len(partes) == 1 else ", ".join(partes[:-1]) + " y " + partes[-1]
    return (texto[0].upper() + texto[1:])[:120]
