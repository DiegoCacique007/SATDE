<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Carga los datos de DEMOSTRACIÓN (ficticios): catálogo de carreras, configuración,
     * 5 usuarios, periodo 2026-B con 3 cortes, 13 alumnos con sus registros,
     * predicciones, factores, escenarios, un plan de intervención y alertas.
     * Contraseña de todos los usuarios: password
     */
    public function run(): void
    {
        DB::unprepared(file_get_contents(database_path('seeders/sql/satde_demo.sql')));
    }
}
