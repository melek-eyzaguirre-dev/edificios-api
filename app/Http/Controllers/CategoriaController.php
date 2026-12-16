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
        return Categoria::query()
            ->when($request->condominio_id, fn ($q, $id) => $q->where('condominio_id', $id))
            ->when($request->modulo, fn ($q, $modulo) => $q->where('modulo', $modulo))
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'condominio_id' => ['required', 'exists:condominios,id'],
            'modulo' => ['required', 'string', Rule::in(self::MODULOS)],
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

        $categoria = Categoria::create([
            ...$data,
            'color' => $data['color'] ?? 'amber',
            'activo' => true,
        ]);

        return response()->json($categoria, 201);
    }

    public function update(Request $request, Categoria $categoria)
    {
        $data = $request->validate([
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

        $categoria->update($data);

        return response()->json($categoria->fresh());
    }

    public function destroy(Categoria $categoria)
    {
        $categoria->delete();

        return response()->noContent();
    }
}
