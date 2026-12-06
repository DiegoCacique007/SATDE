"""Carga y preparación del dataset de deserción (UCI, id 697)."""
import re

import pandas as pd

from config import ARCHIVO_DATASET, CARPETA_DATOS, COLUMNAS, MODOS_CAMBIO_CARRERA, MODOS_OTRA_FASE


def _normalizar(nombre: str) -> str:
    nombre = nombre.replace("\t", " ").replace("’", "'").strip().lower()
    return re.sub(r"\s+", " ", nombre)


def descargar() -> pd.DataFrame:
    """Descarga el dataset desde UCI y lo guarda en datos/ para no volver a bajarlo."""
    from ucimlrepo import fetch_ucirepo

    repo = fetch_ucirepo(id=697)
    df = pd.concat([repo.data.features, repo.data.targets], axis=1)
    CARPETA_DATOS.mkdir(exist_ok=True)
    df.to_csv(ARCHIVO_DATASET, index=False)
    return df


def leer_crudo() -> pd.DataFrame:
    if not ARCHIVO_DATASET.exists():
        return descargar()
    # El CSV oficial de UCI viene separado por ';'; el que guarda descargar() usa ','
    df = pd.read_csv(ARCHIVO_DATASET, sep=";", encoding="utf-8-sig")
    if df.shape[1] == 1:
        df = pd.read_csv(ARCHIVO_DATASET, sep=",", encoding="utf-8-sig")
    return df


def cargar() -> pd.DataFrame:
    """Devuelve el dataset con nombres en español y la columna 'desercion' (1 = abandonó)."""
    df = leer_crudo()
    df.columns = [_normalizar(c) for c in df.columns]

    faltantes = [c for c in COLUMNAS if c not in df.columns]
    if faltantes:
        raise ValueError(f"Columnas no encontradas en el dataset: {faltantes}")

    df = df[list(COLUMNAS)].rename(columns=COLUMNAS)
    df["desercion"] = (df["objetivo"].astype(str).str.strip() == "Dropout").astype(int)
    return agregar_derivadas(df.drop(columns="objetivo"))


def _tasa(numerador: pd.Series, denominador: pd.Series) -> pd.Series:
    return (numerador / denominador.where(denominador > 0)).fillna(0).clip(0, 1)


def agregar_derivadas(df: pd.DataFrame) -> pd.DataFrame:
    """Variables calculadas a partir de datos que el TESVB también tiene."""
    df = df.copy()
    # Vocación: en UCI el orden va de 0 (primera opción) a 9; 0 y 1 se toman como primera opción
    df["primera_opcion"] = (df["orden_solicitud"] <= 1).astype(int)
    df["ingreso_otra_fase"] = df["modo_ingreso"].isin(MODOS_OTRA_FASE).astype(int)
    df["ingreso_cambio_carrera"] = df["modo_ingreso"].isin(MODOS_CAMBIO_CARRERA).astype(int)
    # Avance real: proporción aprobada y cómo cambia del 1.er al 2.º semestre
    df["s1_tasa_aprobacion"] = _tasa(df["s1_aprobadas"], df["s1_inscritas"])
    df["s2_tasa_aprobacion"] = _tasa(df["s2_aprobadas"], df["s2_inscritas"])
    df["cambio_promedio"] = df["s2_promedio"] - df["s1_promedio"]
    df["cambio_aprobacion"] = df["s2_tasa_aprobacion"] - df["s1_tasa_aprobacion"]
    # Abandono silencioso: inscrito en el 2.º semestre pero sin presentar ninguna evaluación
    df["s2_sin_evaluaciones"] = ((df["s2_inscritas"] > 0) & (df["s2_evaluaciones"] == 0)).astype(int)
    return df


if __name__ == "__main__":
    datos = cargar()
    print(datos.shape)
    print(datos["desercion"].value_counts(normalize=True).round(3))
