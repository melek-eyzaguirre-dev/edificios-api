<?php

namespace App\Http\Controllers;

use App\Models\Condominio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class CondominioController extends Controller
{
    public function index()
    {
        return response()->json(Condominio::all());
    }

    public function miCondominio(Request $request)
    {
        $user = $request->user();
        $condominio = $user->condominios()->first()
            ?? $user->unidades()->with('condominio')->first()?->condominio
            ?? Condominio::first();

        if (! $condominio) {
            return response()->json(['message' => 'No hay condominio asociado.'], 404);
        }

        return response()->json($condominio);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'administradora_id' => ['required', 'exists:administradoras,id'],
            'nombre' => ['required', 'string', 'max:255'],
            'direccion' => ['required', 'string', 'max:255'],
            'comuna' => ['nullable', 'string', 'max:100'],
            'ciudad' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $condominio = Condominio::create($validator->validated());

        return response()->json($condominio, 201);
    }

    public function show(Condominio $condominio)
    {
        return response()->json($condominio->load(['unidades', 'espaciosComunes']));
    }

    public function updateBranding(Request $request, Condominio $condominio)
    {
        $data = $request->validate([
            'nombre' => ['sometimes', 'string', 'max:255'],
            'direccion' => ['sometimes', 'string', 'max:255'],
            'mensaje_bienvenida' => ['nullable', 'string', 'max:1000'],
            'mensaje_bienvenida_residente' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'eliminar_logo' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('eliminar_logo') && $condominio->logo_path) {
            Storage::disk('public')->delete($condominio->logo_path);
            $data['logo_path'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($condominio->logo_path && ! str_starts_with($condominio->logo_path, 'http')) {
                Storage::disk('public')->delete($condominio->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('condominios/logos', 'public');
        }

        unset($data['logo'], $data['eliminar_logo']);

        $condominio->update($data);

        return response()->json($condominio->fresh());
    }

    public function logo(Condominio $condominio)
    {
        if (! $condominio->logo_path || ! Storage::disk('public')->exists($condominio->logo_path)) {
            abort(404);
        }

        return Storage::disk('public')->response($condominio->logo_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
