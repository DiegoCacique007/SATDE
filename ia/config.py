"""Configuración del modelo de SATDE: nombres de columnas y grupos de variables."""
from pathlib import Path

RAIZ = Path(__file__).resolve().parent
CARPETA_DATOS = RAIZ / "datos"
CARPETA_MODELOS = RAIZ / "modelos"
ARCHIVO_DATASET = CARPETA_DATOS / "uci_desercion.csv"

SEMILLA = 42

# Nombre original en el dataset de UCI (normalizado) -> nombre en SATDE
COLUMNAS = {
    "marital status": "estado_civil",
    "application mode": "modo_ingreso",
    "application order": "orden_solicitud",
    "course": "carrera",
    "daytime/evening attendance": "turno_diurno",
    "previous qualification": "bachillerato_tipo",
    "previous qualification (grade)": "bachillerato_promedio",
    "nacionality": "nacionalidad",
    "mother's qualification": "escolaridad_madre",
    "father's qualification": "escolaridad_padre",
    "mother's occupation": "ocupacion_madre",
    "father's occupation": "ocupacion_padre",
    "admission grade": "calificacion_admision",
    "displaced": "foraneo",
    "educational special needs": "necesidades_especiales",
    "debtor": "adeudo",
    "tuition fees up to date": "colegiatura_al_corriente",
    "gender": "genero",
    "scholarship holder": "becado",
    "age at enrollment": "edad_ingreso",
    "international": "internacional",
    "curricular units 1st sem (credited)": "s1_convalidadas",
    "curricular units 1st sem (enrolled)": "s1_inscritas",
    "curricular units 1st sem (evaluations)": "s1_evaluaciones",
    "curricular units 1st sem (approved)": "s1_aprobadas",
    "curricular units 1st sem (grade)": "s1_promedio",
    "curricular units 1st sem (without evaluations)": "s1_sin_evaluar",
    "curricular units 2nd sem (credited)": "s2_convalidadas",
    "curricular units 2nd sem (enrolled)": "s2_inscritas",
    "curricular units 2nd sem (evaluations)": "s2_evaluaciones",
    "curricular units 2nd sem (approved)": "s2_aprobadas",
    "curricular units 2nd sem (grade)": "s2_promedio",
    "curricular units 2nd sem (without evaluations)": "s2_sin_evaluar",
    "unemployment rate": "tasa_desempleo",
    "inflation rate": "inflacion",
    "gdp": "pib",
    "target": "objetivo",
}

# Variables con las que SÍ aprende el modelo: académicas y económicas,
# las que el TESVB puede proporcionar en cada corte.
VARIABLES_MODELO = [
    "calificacion_admision",
    "bachillerato_promedio",
    "turno_diurno",
    "adeudo",
    "colegiatura_al_corriente",
    "becado",
    "s1_inscritas", "s1_evaluaciones", "s1_aprobadas", "s1_promedio", "s1_sin_evaluar",
    "s2_inscritas", "s2_evaluaciones", "s2_aprobadas", "s2_promedio", "s2_sin_evaluar",
    # Vocación e ingreso (ficha de admisión)
    "orden_solicitud", "primera_opcion", "ingreso_otra_fase", "ingreso_cambio_carrera",
    # Derivadas: avance real y señales de abandono silencioso
    "s1_tasa_aprobacion", "s2_tasa_aprobacion", "cambio_promedio", "cambio_aprobacion",
    "s2_sin_evaluaciones",
]

# Modos de ingreso del dataset de UCI que sí se usan. Se EXCLUYEN a propósito los que
# delatan la edad (39 = mayores de 23 años; 7, 44, 53 = ya tenían otro título), porque
# serían un sustituto de una variable protegida.
MODOS_OTRA_FASE = [17, 18]            # entró en 2.ª o 3.ª fase: probablemente no era su opción ideal
MODOS_CAMBIO_CARRERA = [42, 43, 51, 57]  # traslado o cambio de carrera/institución

# Variables protegidas: NUNCA entran al modelo; solo sirven para auditar la equidad.
VARIABLES_PROTEGIDAS = ["genero", "edad_ingreso", "estado_civil", "foraneo",
                        "escolaridad_madre", "escolaridad_padre"]

# Variables que DiCE puede mover en los escenarios (lo que el alumno o la escuela pueden cambiar).
# Debe coincidir con la lista blanca del CHECK de contrafactual_cambios.
# Variables que DiCE puede mover en los escenarios: solo lo que todavía se puede cambiar.
# El 1.er semestre ya pasó, así que no se toca; las derivadas (tasas, cambios) se recalculan solas.
VARIABLES_MODIFICABLES = [
    "colegiatura_al_corriente", "adeudo", "becado",
    "s2_evaluaciones", "s2_aprobadas", "s2_promedio",
]

# Nombres legibles para el tutor (se muestran en la ficha del alumno)
ETIQUETAS = {
    "calificacion_admision": "Calificación de admisión",
    "bachillerato_promedio": "Promedio de bachillerato",
    "turno_diurno": "Estudia en turno diurno",
    "adeudo": "Tiene adeudos con la escuela",
    "colegiatura_al_corriente": "Colegiatura al corriente",
    "becado": "Tiene beca",
    "s1_inscritas": "Materias inscritas (1.er semestre)",
    "s1_evaluaciones": "Evaluaciones presentadas (1.er semestre)",
    "s1_aprobadas": "Materias aprobadas (1.er semestre)",
    "s1_promedio": "Promedio (1.er semestre)",
    "s1_sin_evaluar": "Materias sin evaluar (1.er semestre)",
    "s2_inscritas": "Materias inscritas (2.º semestre)",
    "s2_evaluaciones": "Evaluaciones presentadas (2.º semestre)",
    "s2_aprobadas": "Materias aprobadas (2.º semestre)",
    "s2_promedio": "Promedio (2.º semestre)",
    "s2_sin_evaluar": "Materias sin evaluar (2.º semestre)",
    "orden_solicitud": "Lugar de la carrera en su solicitud",
    "primera_opcion": "La carrera fue su primera opción",
    "ingreso_otra_fase": "Ingresó en 2.ª o 3.ª fase",
    "ingreso_cambio_carrera": "Viene de otra carrera o institución",
    "s1_tasa_aprobacion": "Proporción aprobada (1.er semestre)",
    "s2_tasa_aprobacion": "Proporción aprobada (2.º semestre)",
    "cambio_promedio": "Cambio de promedio entre semestres",

    "cambio_aprobacion": "Cambio en la proporción aprobada",
    "s2_sin_evaluaciones": "Inscrito sin presentar evaluaciones (2.º semestre)",
}

# Escala de calificaciones del dataset de UCI (0 a 20; se aprueba con 10)
CALIFICACION_MAXIMA = 20
CALIFICACION_APROBATORIA = 10

# Criterio de equidad del proyecto: diferencia máxima de recall entre grupos.
LIMITE_EQUIDAD = 0.10

# Mitigación: variable protegida cuya brecha se corrige con reponderación
# (None = no mitigar). La variable solo se usa para calcular pesos, nunca para predecir.
VARIABLE_A_MITIGAR = None
ITERACIONES_MITIGACION = 4
REPETICIONES_BOOTSTRAP = 1000
