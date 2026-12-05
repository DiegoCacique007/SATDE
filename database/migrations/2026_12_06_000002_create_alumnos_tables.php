<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Módulo 2 · Alumnos */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumnos', function (Blueprint $table) {
            $table->id();
            $table->string('matricula', 20)->unique();
            $table->char('codigo_anonimo', 8)->unique()->comment('Único dato de identidad que viaja a Python y al LLM');
            $table->string('nombre', 120);
            $table->foreignId('carrera_id')->constrained('carreras');
            $table->unsignedTinyInteger('semestre');
            $table->decimal('promedio_bachillerato', 4, 2)->nullable();
            $table->unsignedTinyInteger('puntaje_admision')->nullable();
            $table->string('tipo_ingreso', 30)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['carrera_id', 'semestre'], 'ix_alumnos_carrera_semestre');
            $table->fullText('nombre', 'ft_alumnos_nombre');
        });
        DB::statement('ALTER TABLE alumnos
            ADD CONSTRAINT ck_alumnos_semestre CHECK (semestre BETWEEN 1 AND 12),
            ADD CONSTRAINT ck_alumnos_bach CHECK (promedio_bachillerato IS NULL OR promedio_bachillerato BETWEEN 0 AND 10),
            ADD CONSTRAINT ck_alumnos_admision CHECK (puntaje_admision IS NULL OR puntaje_admision <= 100)');

        Schema::create('alumnos_datos_sensibles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumno_id')->unique()->constrained('alumnos')->cascadeOnDelete();
            $table->enum('genero', ['M', 'H', 'O', 'ND'])->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('estado_civil', 20)->nullable();
            $table->boolean('foraneo')->nullable();
            $table->string('escolaridad_padres', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('asignaciones_tutor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('tutor_id')->constrained('users');
            $table->foreignId('periodo_id')->constrained('periodos');
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable()->comment('NULL = vigente');
            $table->timestamps();

            $table->index(['tutor_id', 'fecha_fin'], 'ix_asig_tutor_vigente');
            $table->index(['alumno_id', 'fecha_fin'], 'ix_asig_alumno_vigente');
        });
        DB::statement('ALTER TABLE asignaciones_tutor ADD CONSTRAINT ck_asig_fechas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)');
    }

    public function down(): void
    {
        Schema::dropIfExists('asignaciones_tutor');
        Schema::dropIfExists('alumnos_datos_sensibles');
        Schema::dropIfExists('alumnos');
    }
};
