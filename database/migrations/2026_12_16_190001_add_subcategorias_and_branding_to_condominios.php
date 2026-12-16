<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            if (! Schema::hasColumn('categorias', 'parent_id')) {
                $table->foreignId('parent_id')->nullable()->after('modulo')->constrained('categorias')->cascadeOnDelete();
                $table->index(['condominio_id', 'modulo', 'parent_id']);
            }
        });

        Schema::table('novedades', function (Blueprint $table) {
            if (! Schema::hasColumn('novedades', 'subcategoria_id')) {
                $table->foreignId('subcategoria_id')->nullable()->after('categoria_id')->constrained('categorias')->nullOnDelete();
            }
        });

        Schema::table('condominios', function (Blueprint $table) {
            if (! Schema::hasColumn('condominios', 'mensaje_bienvenida')) {
                $table->text('mensaje_bienvenida')->nullable()->after('logo_path');
            }
            if (! Schema::hasColumn('condominios', 'mensaje_bienvenida_residente')) {
                $table->text('mensaje_bienvenida_residente')->nullable()->after('mensaje_bienvenida');
            }
        });
    }

    public function down(): void
    {
        Schema::table('condominios', function (Blueprint $table) {
            $cols = array_filter(
                ['mensaje_bienvenida', 'mensaje_bienvenida_residente'],
                fn (string $c) => Schema::hasColumn('condominios', $c),
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('novedades', function (Blueprint $table) {
            if (Schema::hasColumn('novedades', 'subcategoria_id')) {
                $table->dropConstrainedForeignId('subcategoria_id');
            }
        });

        Schema::table('categorias', function (Blueprint $table) {
            if (Schema::hasColumn('categorias', 'parent_id')) {
                $table->dropConstrainedForeignId('parent_id');
            }
        });
    }
};
