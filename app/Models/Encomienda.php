<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Encomienda extends Model
{
    use HasFactory;

    protected $table = 'encomiendas';

    protected $fillable = [
        'condominio_id',
        'unidad_id',
        'recibido_por',
        'destinatario',
        'courier',
        'descripcion',
        'codigo_retiro',
        'estado',
        'entregada_a',
        'entregada_at',
        'observaciones',
    ];

    protected $casts = [
        'entregada_at' => 'datetime',
    ];

    public function condominio(): BelongsTo
    {
        return $this->belongsTo(Condominio::class);
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(Unidad::class);
    }

    public function recibidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recibido_por');
    }
}
