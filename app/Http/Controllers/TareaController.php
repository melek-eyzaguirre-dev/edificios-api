<?php

namespace App\Http\Controllers;

use App\Models\Tarea;
use Illuminate\Http\Request;

class TareaController extends Controller
{
    private const RELATIONS = ['asignadoA:id,name,rol', 'creadoPor:id,name'];

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Tarea::with(self::RELATIONS)
            ->when($request->condominio_id, fn ($q, $id) => $q->where('condominio_id', $id))
            ->when($request->estado, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($request->rol_objetivo, fn ($q, $rol) => $q->where('rol_objetivo', $rol));

        if (in_array($user->rol, ['personal_aseo', 'personal'], true)) {
            $query->where(function ($sub) use ($user) {
                $sub->where('asignado_a', $user->id)
                    ->orWhereIn('rol_objetivo', ['personal_aseo', 'mantencion', 'todos']);
            });
        }

        return $query->orderByRaw("CASE estado WHEN 'pendiente' THEN 1 WHEN 'en_curso' THEN 2 ELSE 3 END")
            ->latest()
            ->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'condominio_id' => ['required', 'exists:condominios,id'],
            'asignado_a' => ['nullable', 'exists:users,id'],
            'rol_objetivo' => ['required', 'in:personal_aseo,conserje,mantencion,todos'],
            'titulo' => ['required', 'string', 'max:180'],
            'descripcion' => ['nullable', 'string'],
            'zona' => ['nullable', 'string', 'max:100'],
            'prioridad' => ['sometimes', 'in:baja,media,alta'],
            'fecha_limite' => ['nullable', 'date'],
        ]);

        $tarea = Tarea::create([
            ...$data,
            'creado_por' => $request->user()->id,
            'prioridad' => $data['prioridad'] ?? 'media',
            'estado' => 'pendiente',
        ])->load(self::RELATIONS);

        return response()->json($tarea, 201);
    }

    public function update(Request $request, Tarea $tarea)
    {
        $data = $request->validate([
            'asignado_a' => ['nullable', 'exists:users,id'],
            'rol_objetivo' => ['sometimes', 'in:personal_aseo,conserje,mantencion,todos'],
            'titulo' => ['sometimes', 'string', 'max:180'],
            'descripcion' => ['nullable', 'string'],
            'zona' => ['nullable', 'string', 'max:100'],
            'prioridad' => ['sometimes', 'in:baja,media,alta'],
            'estado' => ['sometimes', 'in:pendiente,en_curso,completada'],
            'fecha_limite' => ['nullable', 'date'],
            'observacion_cierre' => ['nullable', 'string', 'max:500'],
        ]);

        if (($data['estado'] ?? null) === 'completada') {
            $data['completada_at'] = now();
        } elseif (isset($data['estado'])) {
            $data['completada_at'] = null;
        }

        $tarea->update($data);

        return response()->json($tarea->fresh(self::RELATIONS));
    }

    public function destroy(Tarea $tarea)
    {
        $tarea->delete();

        return response()->noContent();
    }
}
