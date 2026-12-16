<?php

namespace App\Http\Controllers;

use App\Models\Encomienda;
use Illuminate\Http\Request;

class EncomiendaController extends Controller
{
    private const RELATIONS = ['unidad:id,numero,torre', 'recibidoPor:id,name'];

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Encomienda::with(self::RELATIONS)
            ->when($request->condominio_id, fn ($q, $id) => $q->where('condominio_id', $id))
            ->when($request->estado, fn ($q, $estado) => $q->where('estado', $estado));

        if ($user->rol === 'residente') {
            $unidadIds = $user->unidades()->pluck('unidades.id');
            $query->whereIn('unidad_id', $unidadIds);
        }

        return $query->latest()->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'condominio_id' => ['required', 'exists:condominios,id'],
            'unidad_id' => ['nullable', 'exists:unidades,id'],
            'destinatario' => ['required', 'string', 'max:120'],
            'courier' => ['required', 'string', 'max:80'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ]);

        $encomienda = Encomienda::create([
            ...$data,
            'recibido_por' => $request->user()->id,
            'codigo_retiro' => str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
            'estado' => 'recibida',
        ])->load(self::RELATIONS);

        return response()->json($encomienda, 201);
    }

    public function update(Request $request, Encomienda $encomienda)
    {
        $data = $request->validate([
            'unidad_id' => ['nullable', 'exists:unidades,id'],
            'destinatario' => ['sometimes', 'string', 'max:120'],
            'courier' => ['sometimes', 'string', 'max:80'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'estado' => ['sometimes', 'in:recibida,entregada'],
            'entregada_a' => ['nullable', 'string', 'max:120'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ]);

        if (($data['estado'] ?? null) === 'entregada' && ! $encomienda->entregada_at) {
            $data['entregada_at'] = now();
        }

        if (($data['estado'] ?? null) === 'recibida') {
            $data['entregada_at'] = null;
            $data['entregada_a'] = null;
        }

        $encomienda->update($data);

        return response()->json($encomienda->fresh(self::RELATIONS));
    }

    public function destroy(Encomienda $encomienda)
    {
        $encomienda->delete();

        return response()->noContent();
    }
}
