<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    use HasFactory;

    protected $table = 'categorias';

    protected $fillable = [
        'condominio_id',
        'modulo',
        'parent_id',
        'nombre',
        'color',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function condominio(): BelongsTo
    {
        return $this->belongsTo(Condominio::class);
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'parent_id');
    }

    public function subcategorias(): HasMany
    {
        return $this->hasMany(Categoria::class, 'parent_id')->where('activo', true)->orderBy('nombre');
    }
}
