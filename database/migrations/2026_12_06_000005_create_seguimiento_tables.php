<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Módulo 4 · Seguimiento */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planes_intervencion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prediccion_id')->constrained('predicciones');
            $table->foreignId('tutor_id')->constrained('users');
            $table->enum('estado', ['generado', 'aceptado', 'editado', 'descartado'])->default('generado');
            $table->string('modelo_llm', 60);
            $table->char('hash_prompt', 64)->comment('No se guarda el texto del prompt');
            $table->unsignedInteger('tiempo_respuesta_ms')->nullable();
            $table->text('notas_tutor')->nullable();
            $table->dateTime('decidido_en')->nullable();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE planes_intervencion ADD CONSTRAINT ck_plan_decision CHECK (estado = 'generado' OR decidido_en IS NOT NULL)");

        Schema::create('recomendaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_intervencion_id')->constrained('planes_intervencion')->cascadeOnDelete();
            $table->unsignedTinyInteger('orden');
            $table->string('titulo', 150);
            $table->text('detalle');
            $table->string('plazo', 60)->nullable();
            $table->enum('tipo_fuente', ['shap', 'contrafactual']);
            // Sin ON DELETE: MariaDB no permite CHECK sobre columnas con CASCADE o SET NULL
            $table->foreignId('factor_shap_id')->nullable()->constrained('factores_shap');
            $table->foreignId('contrafactual_id')->nullable()->constrained('contrafactuales');
            $table->unsignedTinyInteger('calificacion_tutor')->nullable()->comment('1 a 5');
            $table->timestamps();
            $table->unique(['plan_intervencion_id', 'orden']);
        });
        // R8: toda recomendación tiene fuente y coincide con su tipo
        DB::statement("ALTER TABLE recomendaciones
            ADD CONSTRAINT ck_rec_fuente CHECK (
                (tipo_fuente = 'shap' AND factor_shap_id IS NOT NULL) OR
                (tipo_fuente = 'contrafactual' AND contrafactual_id IS NOT NULL)),
            ADD CONSTRAINT ck_rec_calif CHECK (calificacion_tutor IS NULL OR calificacion_tutor BETWEEN 1 AND 5)");

        Schema::create('intervenciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('tutor_id')->constrained('users');
            $table->foreignId('plan_intervencion_id')->nullable()->constrained('planes_intervencion');
            $table->enum('tipo', ['tutoria', 'asesoria', 'psicologia', 'becas', 'familia', 'otro']);
            $table->date('fecha');
            $table->date('fecha_seguimiento')->nullable();
            $table->enum('siguio_recomendacion', ['si', 'parcial', 'no'])->nullable();
            $table->text('observaciones');
            $table->timestamps();
            $table->index(['alumno_id', 'fecha'], 'ix_int_alumno_fecha');
        });
        DB::statement('ALTER TABLE intervenciones
            ADD CONSTRAINT ck_int_seguimiento CHECK (fecha_seguimiento IS NULL OR fecha_seguimiento >= fecha),
            ADD CONSTRAINT ck_int_siguio CHECK (siguio_recomendacion IS NULL OR plan_intervencion_id IS NOT NULL)');

        Schema::create('alertas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prediccion_id')->unique()->constrained('predicciones');
            $table->foreignId('prediccion_anterior_id')->nullable()->constrained('predicciones');
            $table->foreignId('tutor_id')->constrained('users');
            $table->enum('tipo', ['riesgo_alto', 'aumento']);
            $table->string('motivo');
            $table->dateTime('vista_en')->nullable()->comment('NULL = nueva');
            $table->timestamps();
            $table->index(['tutor_id', 'vista_en'], 'ix_alertas_tutor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas');
        Schema::dropIfExists('intervenciones');
        Schema::dropIfExists('recomendaciones');
        Schema::dropIfExists('planes_intervencion');
    }
};
