<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tarea extends Model
{
    use HasFactory;

    protected $table = 'tareas';

    protected $fillable = [
        'condominio_id',
        'asignado_a',
        'creado_por',
        'rol_objetivo',
        'titulo',
        'descripcion',
        'zona',
        'prioridad',
        'estado',
        'fecha_limite',
        'completada_at',
        'observacion_cierre',
    ];

    protected $casts = [
        'fecha_limite' => 'date:Y-m-d',
        'completada_at' => 'datetime',
    ];

    public function condominio(): BelongsTo
    {
        return $this->belongsTo(Condominio::class);
    }

    public function asignadoA(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asignado_a');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
