<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * R7: los escenarios del modelo también proponen aprobar más materias,
 * así que materias_aprobadas entra a la lista blanca de variables modificables.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE contrafactual_cambios DROP CONSTRAINT ck_cfc_variable');
        DB::statement("ALTER TABLE contrafactual_cambios ADD CONSTRAINT ck_cfc_variable CHECK (variable IN (
            'promedio_general','materias_aprobadas','materias_reprobadas','asistencia_pct','asesorias_horas','adeudo_colegiatura','beca'))");
    }

    public function down(): void
    {
        DB::statement("DELETE FROM contrafactual_cambios WHERE variable = 'materias_aprobadas'");
        DB::statement('ALTER TABLE contrafactual_cambios DROP CONSTRAINT ck_cfc_variable');
        DB::statement("ALTER TABLE contrafactual_cambios ADD CONSTRAINT ck_cfc_variable CHECK (variable IN (
            'promedio_general','materias_reprobadas','asistencia_pct','asesorias_horas','adeudo_colegiatura','beca'))");
    }
};
