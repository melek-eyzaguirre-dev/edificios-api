<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cargos_gastos_comunes', function (Blueprint $table) {
            if (! Schema::hasColumn('cargos_gastos_comunes', 'estado')) {
                $table->string('estado', 20)->default('pendiente')->after('pagado');
            }

            if (! Schema::hasColumn('cargos_gastos_comunes', 'fecha_pago')) {
                $table->date('fecha_pago')->nullable()->after('vencimiento');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cargos_gastos_comunes', function (Blueprint $table) {
            $columns = array_filter(
                ['estado', 'fecha_pago'],
                fn (string $col) => Schema::hasColumn('cargos_gastos_comunes', $col)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};