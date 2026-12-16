<?php

namespace App\Http\Controllers;

use App\Models\Novedad;
use Illuminate\Http\Request;

class NovedadController extends Controller
{
    private const RELATIONS = [
        'registradoPor:id,name',
        'turno.usuario:id,name',
        'categoria:id,nombre,color',
        'subcategoria:id,nombre,color,parent_id',
    ];

    public function index(Request $request)
    {
        return Novedad::with(self::RELATIONS)
            ->when($request->condominio_id, fn ($query, $id) => $query->where('condominio_id', $id))
            ->when($request->categoria_id, fn ($query, $id) => $query->where('categoria_id', $id))
            ->when($request->subcategoria_id, fn ($query, $id) => $query->where('subcategoria_id', $id))
            ->when($request->estado, fn ($query, $estado) => $query->where('estado', $estado))
            ->when($request->prioridad, fn ($query, $prioridad) => $query->where('prioridad', $prioridad))
            ->when($request->q, function ($query, $term) {
                $query->where(function ($sub) use ($term) {
                    $sub->where('titulo', 'like', "%{$term}%")
                        ->orWhere('descripcion', 'like', "%{$term}%");
                });
            })
            ->latest()
            ->paginate(20);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'condominio_id' => ['required', 'exists:condominios,id'],
            'turno_id' => ['nullable', 'exists:turnos,id'],
            'categoria_id' => ['nullable', 'exists:categorias,id'],
            'subcategoria_id' => ['nullable', 'exists:categorias,id'],
            'fecha_hora' => ['nullable', 'date'],
            'titulo' => ['required', 'string', 'max:255'],
            'descripcion' => ['required', 'string'],
            'prioridad' => ['sometimes', 'in:baja,media,alta,critica'],
            'evidencia' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,mp3,wav,m4a,ogg', 'max:20480'],
        ]);

        $data['registrado_por'] = $request->user()->id;
        $data['prioridad'] = $data['prioridad'] ?? 'media';
        $data['estado'] = 'abierta';

        if (! empty($data['fecha_hora'])) {
            $data['created_at'] = $data['fecha_hora'];
        }
        unset($data['fecha_hora'], $data['evidencia']);

        if ($request->hasFile('evidencia')) {
            $file = $request->file('evidencia');
            $data['evidencia_path'] = $file->store('novedades/evidencias', 'private');
            $data['evidencia_mime'] = $file->getMimeType();
        }

        $novedad = Novedad::create($data)->load(self::RELATIONS);

        return response()->json($novedad, 201);
    }

    public function update(Request $request, Novedad $novedad)
    {
        $data = $request->validate([
            'categoria_id' => ['nullable', 'exists:categorias,id'],
            'subcategoria_id' => ['nullable', 'exists:categorias,id'],
            'titulo' => ['sometimes', 'string', 'max:255'],
            'descripcion' => ['sometimes', 'string'],
            'prioridad' => ['sometimes', 'in:baja,media,alta,critica'],
            'estado' => ['sometimes', 'in:abierta,en_proceso,resuelta'],
        ]);

        if (($data['estado'] ?? null) === 'resuelta') {
            $data['resuelta_at'] = now();
        }

        $novedad->update($data);

        return $novedad->fresh(self::RELATIONS);
    }

    public function destroy(Novedad $novedad)
    {
        $novedad->delete();

        return response()->noContent();
    }
}
