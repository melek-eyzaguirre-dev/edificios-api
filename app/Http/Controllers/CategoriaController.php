<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoriaController extends Controller
{
    private const MODULOS = ['novedades', 'proveedores', 'inventario', 'gastos_comunes', 'visitas', 'reservas'];

    private const COLORES = ['ink', 'amber', 'sky', 'emerald', 'rose', 'violet', 'orange'];

    public function index(Request $request)
    {
        $query = Categoria::query()
            ->with('subcategorias')
            ->when($request->condominio_id, fn ($q, $id) => $q->where('condominio_id', $id))
            ->when($request->modulo, fn ($q, $modulo) => $q->where('modulo', $modulo))
            ->where('activo', true);

        if ($request->boolean('solo_raices', true)) {
            $query->whereNull('parent_id');
        }

        return $query->orderBy('nombre')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'condominio_id' => ['required', 'exists:condominios,id'],
            'modulo' => ['required', 'string', Rule::in(self::MODULOS)],
            'parent_id' => ['nullable', 'exists:categorias,id'],
            'nombre' => [
                'required',
                'string',
                'max:80',
                Rule::unique('categorias', 'nombre')
                    ->where('condominio_id', $request->input('condominio_id'))
                    ->where('modulo', $request->input('modulo')),
            ],
            'color' => ['sometimes', 'string', Rule::in(self::COLORES)],
        ]);

        // Si es subcategoría y no se especificó color, hereda el color de la categoría padre
        if (! empty($data['parent_id']) && empty($data['color'])) {
            $padre = Categoria::find($data['parent_id']);
            $data['color'] = $padre?->color ?? 'amber';
        }

        $categoria = Categoria::create([
            ...$data,
            'color' => $data['color'] ?? 'amber',
            'activo' => true,
        ])->load('subcategorias');

        return response()->json($categoria, 201);
    }

    public function update(Request $request, Categoria $categoria)
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'exists:categorias,id'],
            'nombre' => [
                'sometimes',
                'string',
                'max:80',
                Rule::unique('categorias', 'nombre')
                    ->where('condominio_id', $categoria->condominio_id)
                    ->where('modulo', $categoria->modulo)
                    ->ignore($categoria->id),
            ],
            'color' => ['sometimes', 'string', Rule::in(self::COLORES)],
            'activo' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['parent_id']) && (int) $data['parent_id'] === (int) $categoria->id) {
            return response()->json(['message' => 'Una categoría no puede ser subcategoría de sí misma.'], 422);
        }

        $categoria->update($data);

        return response()->json($categoria->fresh('subcategorias'));
    }

    public function destroy(Categoria $categoria)
    {
        $categoria->delete();

        return response()->noContent();
    }
}
