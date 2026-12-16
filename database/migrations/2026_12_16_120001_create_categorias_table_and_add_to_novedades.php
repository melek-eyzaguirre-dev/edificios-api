<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categorias')) {
            Schema::create('categorias', function (Blueprint $table) {
                $table->id();
                $table->foreignId('condominio_id')->constrained()->cascadeOnDelete();
                $table->string('modulo', 40);
                $table->string('nombre', 80);
                $table->string('color', 20)->default('amber');
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->unique(['condominio_id', 'modulo', 'nombre']);
                $table->index(['condominio_id', 'modulo']);
            });
        }

        Schema::table('novedades', function (Blueprint $table) {
            if (! Schema::hasColumn('novedades', 'categoria_id')) {
                $table->foreignId('categoria_id')->nullable()->after('turno_id')->constrained('categorias')->nullOnDelete();
            }
            if (! Schema::hasColumn('novedades', 'evidencia_path')) {
                $table->string('evidencia_path')->nullable()->after('estado');
            }
            if (! Schema::hasColumn('novedades', 'evidencia_mime')) {
                $table->string('evidencia_mime', 100)->nullable()->after('evidencia_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('novedades', function (Blueprint $table) {
            if (Schema::hasColumn('novedades', 'categoria_id')) {
                $table->dropConstrainedForeignId('categoria_id');
            }
        });

        Schema::dropIfExists('categorias');
    }
};
