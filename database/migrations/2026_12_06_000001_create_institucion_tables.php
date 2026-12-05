<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Módulo 1 · Institución y usuarios */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carreras', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 10)->unique();
            $table->string('nombre', 120);
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('rol', ['tutor', 'coordinador', 'admin'])->default('tutor')->after('password');
            $table->foreignId('carrera_id')->nullable()->after('rol')->constrained('carreras');
            $table->boolean('activo')->default(true)->after('carrera_id');
            $table->softDeletes();
        });
        DB::statement("ALTER TABLE users ADD CONSTRAINT ck_users_carrera CHECK (rol = 'admin' OR carrera_id IS NOT NULL)");

        Schema::create('periodos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 20)->unique();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->timestamps();
        });
        DB::statement('ALTER TABLE periodos ADD CONSTRAINT ck_periodos_fechas CHECK (fecha_fin > fecha_inicio)');

        Schema::create('cortes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_id')->constrained('periodos');
            $table->unsignedTinyInteger('numero')->comment('0 = inscripción');
            $table->date('fecha_corte');
            $table->boolean('es_actual')->default(false);
            $table->timestamps();
            $table->unique(['periodo_id', 'numero']);
        });
        DB::statement('ALTER TABLE cortes ADD CONSTRAINT ck_cortes_numero CHECK (numero BETWEEN 0 AND 4)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cortes');
        Schema::dropIfExists('periodos');
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS ck_users_carrera');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('carrera_id');
            $table->dropColumn(['rol', 'activo', 'deleted_at']);
        });
        Schema::dropIfExists('carreras');
    }
};
