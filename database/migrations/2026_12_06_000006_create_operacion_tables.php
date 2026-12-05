<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Módulo 5 · Auditoría, configuración e investigación */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bitacora_accesos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('alumno_id')->nullable()->constrained('alumnos')->nullOnDelete();
            $table->string('accion', 40);
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['alumno_id', 'created_at'], 'ix_bit_alumno');
        });

        Schema::create('configuraciones', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->json('valor');
            $table->string('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('evaluaciones_piloto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->enum('grupo', ['solo_puntaje', 'sistema_completo']);
            $table->json('respuestas_sus')->comment('10 respuestas de 1 a 5');
            $table->decimal('puntaje_sus', 5, 2);
            $table->unsignedTinyInteger('utilidad_percibida')->nullable();
            $table->text('comentarios')->nullable();
            $table->timestamps();
        });
        DB::statement('ALTER TABLE evaluaciones_piloto
            ADD CONSTRAINT ck_eval_sus CHECK (puntaje_sus BETWEEN 0 AND 100),
            ADD CONSTRAINT ck_eval_util CHECK (utilidad_percibida IS NULL OR utilidad_percibida BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluaciones_piloto');
        Schema::dropIfExists('configuraciones');
        Schema::dropIfExists('bitacora_accesos');
    }
};
