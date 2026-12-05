<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Vistas para Python, reportes e investigación, y disparadores de integridad */
return new class extends Migration
{
    public function up(): void
    {
        // v_dataset_modelo
        DB::statement('CREATE VIEW v_dataset_modelo AS
SELECT a.codigo_anonimo,
       r.id               AS registro_academico_id,
       r.corte_id,
       c.clave            AS carrera,
       a.semestre,
       a.promedio_bachillerato,
       a.puntaje_admision,
       r.promedio_general,
       r.materias_inscritas,
       r.materias_aprobadas,
       r.materias_reprobadas,
       r.creditos_aprobados,
       r.asistencia_pct,
       r.asesorias_horas,
       r.adeudo_colegiatura,
       r.meses_adeudo,
       r.beca,
       r.trabaja_horas_semana,
       r.estado_final
FROM registros_academicos r
JOIN alumnos  a ON a.id = r.alumno_id AND a.deleted_at IS NULL
JOIN carreras c ON c.id = a.carrera_id');

        // v_riesgo_actual
        DB::statement('CREATE VIEW v_riesgo_actual AS
SELECT a.id AS alumno_id, a.matricula, a.nombre, a.carrera_id, a.semestre,
       p.id AS prediccion_id, p.probabilidad, p.nivel,
       asg.tutor_id
FROM alumnos a
JOIN cortes co ON co.es_actual = 1
LEFT JOIN modelos_ia m ON m.activo = 1
LEFT JOIN predicciones p
       ON p.alumno_id = a.id AND p.corte_id = co.id AND p.modelo_ia_id = m.id
LEFT JOIN asignaciones_tutor asg
       ON asg.alumno_id = a.id AND asg.fecha_fin IS NULL
WHERE a.deleted_at IS NULL');

        // v_equidad
        DB::statement('CREATE VIEW v_equidad AS
SELECT p.corte_id, p.modelo_ia_id, p.probabilidad, p.nivel,
       r.estado_final,
       s.genero,
       CASE
         WHEN s.fecha_nacimiento IS NULL THEN \'ND\'
         WHEN TIMESTAMPDIFF(YEAR, s.fecha_nacimiento, CURDATE()) <= 20 THEN \'17 a 20\'
         WHEN TIMESTAMPDIFF(YEAR, s.fecha_nacimiento, CURDATE()) <= 24 THEN \'21 a 24\'
         ELSE \'25 o más\'
       END AS rango_edad,
       r.beca,
       (r.trabaja_horas_semana > 0) AS trabaja
FROM predicciones p
JOIN registros_academicos r ON r.id = p.registro_academico_id
LEFT JOIN alumnos_datos_sensibles s ON s.alumno_id = p.alumno_id');

        // v_investigacion_planes
        DB::statement('CREATE VIEW v_investigacion_planes AS
SELECT a.codigo_anonimo,
       pl.id AS plan_id, pl.estado, pl.modelo_llm, pl.tiempo_respuesta_ms,
       re.orden, re.tipo_fuente, re.calificacion_tutor,
       p.probabilidad AS riesgo_al_generar,
       (SELECT COUNT(*) FROM intervenciones i WHERE i.plan_intervencion_id = pl.id) AS intervenciones_derivadas,
       (SELECT MAX(i.siguio_recomendacion) FROM intervenciones i WHERE i.plan_intervencion_id = pl.id) AS siguio_recomendacion
FROM planes_intervencion pl
JOIN predicciones p ON p.id = pl.prediccion_id
JOIN alumnos a      ON a.id = p.alumno_id
JOIN recomendaciones re ON re.plan_intervencion_id = pl.id');

        // v_investigacion_riesgo
        DB::statement('CREATE VIEW v_investigacion_riesgo AS
SELECT a.codigo_anonimo,
       p1.corte_id AS corte_inicial, p1.probabilidad AS riesgo_inicial,
       p2.corte_id AS corte_siguiente, p2.probabilidad AS riesgo_siguiente,
       ROUND(p2.probabilidad - p1.probabilidad, 4) AS cambio,
       EXISTS (SELECT 1 FROM intervenciones i
               JOIN cortes c1 ON c1.id = p1.corte_id
               JOIN cortes c2 ON c2.id = p2.corte_id
               WHERE i.alumno_id = a.id
                 AND i.fecha >  c1.fecha_corte
                 AND i.fecha <= c2.fecha_corte) AS tuvo_intervencion
FROM predicciones p1
JOIN cortes c ON c.id = p1.corte_id
JOIN cortes cn ON cn.periodo_id = c.periodo_id AND cn.numero = c.numero + 1
JOIN predicciones p2 ON p2.alumno_id = p1.alumno_id
                    AND p2.corte_id = cn.id
                    AND p2.modelo_ia_id = p1.modelo_ia_id
JOIN alumnos a ON a.id = p1.alumno_id');

        // R14: la bitácora solo admite inserciones
        DB::unprepared("CREATE TRIGGER trg_bitacora_sin_update BEFORE UPDATE ON bitacora_accesos FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La bitácora no se puede modificar'");
        DB::unprepared("CREATE TRIGGER trg_bitacora_sin_delete BEFORE DELETE ON bitacora_accesos FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La bitácora no se puede borrar'");

        // R9: una predicción nunca se modifica
        DB::unprepared("CREATE TRIGGER trg_prediccion_inmutable BEFORE UPDATE ON predicciones FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las predicciones no se modifican, calcula una nueva'");
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_prediccion_inmutable');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_bitacora_sin_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_bitacora_sin_update');
        DB::statement('DROP VIEW IF EXISTS v_investigacion_riesgo, v_investigacion_planes, v_equidad, v_riesgo_actual, v_dataset_modelo');
    }
};
