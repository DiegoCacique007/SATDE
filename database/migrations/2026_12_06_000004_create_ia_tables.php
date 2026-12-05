<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Módulo 3 · Inteligencia artificial */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modelos_ia', function (Blueprint $table) {
            $table->id();
            $table->string('version', 20)->unique();
            $table->string('algoritmo', 40);
            $table->json('hiperparametros')->nullable();
            $table->decimal('f1', 4, 3)->nullable();
            $table->decimal('recall_abandono', 4, 3)->nullable();
            $table->decimal('auc', 4, 3)->nullable();
            $table->unsignedInteger('registros_entrenamiento')->nullable();
            $table->string('archivo');
            $table->char('hash_archivo', 64);
            $table->boolean('activo')->default(false);
            $table->dateTime('entrenado_en');
            $table->timestamps();
        });
        DB::statement('ALTER TABLE modelos_ia ADD CONSTRAINT ck_modelos_metricas CHECK (
            (f1 IS NULL OR f1 BETWEEN 0 AND 1) AND
            (recall_abandono IS NULL OR recall_abandono BETWEEN 0 AND 1) AND
            (auc IS NULL OR auc BETWEEN 0 AND 1))');

        Schema::create('ejecuciones_modelo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modelo_ia_id')->constrained('modelos_ia');
            $table->foreignId('corte_id')->constrained('cortes');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('estado', ['en_cola', 'procesando', 'terminada', 'fallida'])->default('en_cola');
            $table->unsignedInteger('alumnos_procesados')->default(0);
            $table->dateTime('iniciada_en')->nullable();
            $table->dateTime('terminada_en')->nullable();
            $table->text('mensaje_error')->nullable();
            $table->timestamps();
        });
        DB::statement('ALTER TABLE ejecuciones_modelo ADD CONSTRAINT ck_ejec_fechas CHECK (terminada_en IS NULL OR iniciada_en IS NULL OR terminada_en >= iniciada_en)');

        Schema::create('predicciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('corte_id')->constrained('cortes');
            $table->foreignId('registro_academico_id')->constrained('registros_academicos')->comment('Datos exactos usados');
            $table->foreignId('modelo_ia_id')->constrained('modelos_ia');
            $table->foreignId('ejecucion_modelo_id')->constrained('ejecuciones_modelo');
            $table->decimal('probabilidad', 5, 4);
            $table->enum('nivel', ['alto', 'medio', 'bajo']);
            $table->decimal('valor_base', 5, 4)->comment('Base de SHAP');
            $table->timestamps();

            $table->unique(['alumno_id', 'corte_id', 'modelo_ia_id']);
            $table->index(['corte_id', 'nivel', 'probabilidad'], 'ix_pred_lista');
            $table->index(['alumno_id', 'corte_id'], 'ix_pred_alumno');
        });
        DB::statement('ALTER TABLE predicciones ADD CONSTRAINT ck_pred_prob CHECK (probabilidad BETWEEN 0 AND 1 AND valor_base BETWEEN 0 AND 1)');

        Schema::create('factores_shap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prediccion_id')->constrained('predicciones')->cascadeOnDelete();
            $table->string('variable', 60);
            $table->string('etiqueta', 80);
            $table->string('valor', 40);
            $table->decimal('impacto', 6, 4)->comment('+ sube el riesgo, - lo baja');
            $table->unsignedTinyInteger('orden');
            $table->timestamps();
            $table->unique(['prediccion_id', 'orden']);
        });

        Schema::create('contrafactuales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prediccion_id')->constrained('predicciones')->cascadeOnDelete();
            $table->string('titulo', 120);
            $table->decimal('probabilidad_resultante', 5, 4);
            $table->boolean('es_factible')->default(true);
            $table->timestamps();
        });
        DB::statement('ALTER TABLE contrafactuales ADD CONSTRAINT ck_cf_prob CHECK (probabilidad_resultante BETWEEN 0 AND 1)');

        Schema::create('contrafactual_cambios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrafactual_id')->constrained('contrafactuales')->cascadeOnDelete();
            $table->string('variable', 60);
            $table->string('valor_actual', 40);
            $table->string('valor_propuesto', 40);
            $table->timestamps();
            $table->unique(['contrafactual_id', 'variable']);
        });
        // R7: lista blanca de variables modificables
        DB::statement("ALTER TABLE contrafactual_cambios ADD CONSTRAINT ck_cfc_variable CHECK (variable IN (
            'promedio_general','materias_reprobadas','asistencia_pct','asesorias_horas','adeudo_colegiatura','beca'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('contrafactual_cambios');
        Schema::dropIfExists('contrafactuales');
        Schema::dropIfExists('factores_shap');
        Schema::dropIfExists('predicciones');
        Schema::dropIfExists('ejecuciones_modelo');
        Schema::dropIfExists('modelos_ia');
    }
};
