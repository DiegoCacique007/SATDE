<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Módulo 5 (importación) y registros académicos por corte */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perfiles_importacion', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80)->unique();
            $table->json('mapeo')->comment('columna del archivo -> columna de SATDE');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('importaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('corte_id')->constrained('cortes');
            $table->foreignId('perfil_importacion_id')->nullable()->constrained('perfiles_importacion')->nullOnDelete();
            $table->string('nombre_archivo');
            $table->char('hash_archivo', 64);
            $table->enum('tipo', ['corte', 'historico'])->default('corte');
            $table->enum('estado', ['validando', 'con_errores', 'importada', 'cancelada'])->default('validando');
            $table->unsignedInteger('filas_validas')->default(0);
            $table->unsignedInteger('filas_error')->default(0);
            $table->timestamps();
            $table->unique(['corte_id', 'hash_archivo']);
        });

        Schema::create('errores_importacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('importacion_id')->constrained('importaciones')->cascadeOnDelete();
            $table->unsignedInteger('fila');
            $table->string('columna', 60)->nullable();
            $table->string('mensaje');
            $table->timestamps();
        });

        Schema::create('registros_academicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('corte_id')->constrained('cortes');
            $table->foreignId('importacion_id')->nullable()->constrained('importaciones')->nullOnDelete();
            $table->decimal('promedio_general', 4, 2)->nullable();
            $table->unsignedTinyInteger('materias_inscritas')->default(0);
            $table->unsignedTinyInteger('materias_aprobadas')->default(0);
            $table->unsignedTinyInteger('materias_reprobadas')->default(0);
            $table->unsignedSmallInteger('creditos_aprobados')->default(0);
            $table->unsignedTinyInteger('asistencia_pct')->nullable();
            $table->unsignedTinyInteger('asesorias_horas')->default(0);
            $table->unsignedSmallInteger('accesos_plataforma')->nullable();
            $table->boolean('adeudo_colegiatura')->default(false);
            $table->unsignedTinyInteger('meses_adeudo')->default(0);
            $table->boolean('beca')->default(false);
            $table->unsignedTinyInteger('trabaja_horas_semana')->default(0);
            $table->enum('estado_final', ['abandono', 'inscrito', 'egresado'])->nullable()->comment('Solo en datos históricos');
            $table->timestamps();
            $table->unique(['alumno_id', 'corte_id']);
        });
        DB::statement('ALTER TABLE registros_academicos
            ADD CONSTRAINT ck_reg_promedio CHECK (promedio_general IS NULL OR promedio_general BETWEEN 0 AND 10),
            ADD CONSTRAINT ck_reg_materias CHECK (materias_aprobadas + materias_reprobadas <= materias_inscritas),
            ADD CONSTRAINT ck_reg_asistencia CHECK (asistencia_pct IS NULL OR asistencia_pct <= 100),
            ADD CONSTRAINT ck_reg_adeudo CHECK (adeudo_colegiatura = 1 OR meses_adeudo = 0),
            ADD CONSTRAINT ck_reg_trabajo CHECK (trabaja_horas_semana <= 60)');
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_academicos');
        Schema::dropIfExists('errores_importacion');
        Schema::dropIfExists('importaciones');
        Schema::dropIfExists('perfiles_importacion');
    }
};
