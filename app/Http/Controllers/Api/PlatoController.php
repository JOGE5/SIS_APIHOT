<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plato;
use Illuminate\Http\Request;

class PlatoController extends Controller
{
    public function index(Request $request)
    {
        $query = Plato::where('estado', 1);

        if ($request->filled('buscar')) {
            $query->where(function ($q) use ($request) {
                $q->where('nombre', 'like', '%' . $request->buscar . '%')
                  ->orWhere('categoria', 'like', '%' . $request->buscar . '%')
                  ->orWhere('estado_plato', 'like', '%' . $request->buscar . '%');
            });
        }

        if ($request->filled('estado_plato')) {
            $query->where('estado_plato', $request->estado_plato);
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate(8),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'categoria' => ['required', 'string', 'max:80'],
            'precio' => ['required', 'numeric', 'min:0'],
            'descripcion' => ['nullable', 'string'],
            'estado_plato' => ['required', 'in:disponible,no_disponible'],
            'imagen' => ['nullable', 'string'],
        ]);

        $plato = Plato::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Plato registrado correctamente.',
            'data' => $plato,
        ], 201);
    }

    public function show(Plato $plato)
    {
        if ($plato->estado != 1) {
            return response()->json([
                'success' => false,
                'message' => 'Plato no encontrado.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $plato,
        ]);
    }

    public function update(Request $request, Plato $plato)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'categoria' => ['required', 'string', 'max:80'],
            'precio' => ['required', 'numeric', 'min:0'],
            'descripcion' => ['nullable', 'string'],
            'estado_plato' => ['required', 'in:disponible,no_disponible'],
            'imagen' => ['nullable', 'string'],
        ]);

        $plato->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Plato actualizado correctamente.',
            'data' => $plato,
        ]);
    }

    public function destroy(Plato $plato)
    {
        $plato->update([
            'estado' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Plato dado de baja correctamente.',
        ]);
    }
}