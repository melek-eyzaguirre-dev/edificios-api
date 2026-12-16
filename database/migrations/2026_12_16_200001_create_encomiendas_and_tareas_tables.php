<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('encomiendas')) {
            Schema::create('encomiendas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('condominio_id')->constrained()->cascadeOnDelete();
                $table->foreignId('unidad_id')->nullable()->constrained('unidades')->nullOnDelete();
                $table->foreignId('recibido_por')->constrained('users')->restrictOnDelete();
                $table->string('destinatario', 120);
                $table->string('courier', 80)->default('Mercado Libre');
                $table->string('descripcion', 255)->nullable();
                $table->string('codigo_retiro', 12);
                $table->enum('estado', ['recibida', 'entregada'])->default('recibida');
                $table->string('entregada_a', 120)->nullable();
                $table->timestamp('entregada_at')->nullable();
                $table->text('observaciones')->nullable();
                $table->timestamps();

                $table->index(['condominio_id', 'estado']);
                $table->index(['unidad_id', 'estado']);
            });
        }

        if (! Schema::hasTable('tareas')) {
            Schema::create('tareas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('condominio_id')->constrained()->cascadeOnDelete();
                $table->foreignId('asignado_a')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
                $table->string('rol_objetivo', 40)->default('personal_aseo');
                $table->string('titulo', 180);
                $table->text('descripcion')->nullable();
                $table->string('zona', 100)->nullable();
                $table->enum('prioridad', ['baja', 'media', 'alta'])->default('media');
                $table->enum('estado', ['pendiente', 'en_curso', 'completada'])->default('pendiente');
                $table->date('fecha_limite')->nullable();
                $table->timestamp('completada_at')->nullable();
                $table->text('observacion_cierre')->nullable();
                $table->timestamps();

                $table->index(['condominio_id', 'estado']);
                $table->index(['condominio_id', 'rol_objetivo']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tareas');
        Schema::dropIfExists('encomiendas');
    }
};
