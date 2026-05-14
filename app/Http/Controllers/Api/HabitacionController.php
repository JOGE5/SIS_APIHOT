<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Habitacion;
use Illuminate\Http\Request;

class HabitacionController extends Controller
{
    public function index(Request $request)
    {
        $query = Habitacion::where('estado', 1);

        if ($request->filled('buscar')) {
            $query->where(function ($q) use ($request) {
                $q->where('numero', 'like', '%' . $request->buscar . '%')
                  ->orWhere('tipo', 'like', '%' . $request->buscar . '%')
                  ->orWhere('estado_habitacion', 'like', '%' . $request->buscar . '%');
            });
        }

        if ($request->filled('estado_habitacion')) {
            $query->where('estado_habitacion', $request->estado_habitacion);
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate(8),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'numero' => ['required', 'string', 'max:20', 'unique:habitaciones,numero'],
            'tipo' => ['required', 'string', 'max:50'],
            'capacidad' => ['required', 'integer', 'min:1'],
            'precio_noche' => ['required', 'numeric', 'min:0'],
            'estado_habitacion' => ['required', 'in:libre,ocupada,reservada,mantenimiento'],
            'descripcion' => ['nullable', 'string'],
            'imagen' => ['nullable', 'string'],
        ]);

        $habitacion = Habitacion::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Habitación registrada correctamente.',
            'data' => $habitacion,
        ], 201);
    }

    public function show(Habitacion $habitacion)
    {
        if ($habitacion->estado != 1) {
            return response()->json([
                'success' => false,
                'message' => 'Habitación no encontrada.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $habitacion,
        ]);
    }

    public function update(Request $request, Habitacion $habitacion)
    {
        $request->validate([
            'numero' => ['required', 'string', 'max:20', 'unique:habitaciones,numero,' . $habitacion->id],
            'tipo' => ['required', 'string', 'max:50'],
            'capacidad' => ['required', 'integer', 'min:1'],
            'precio_noche' => ['required', 'numeric', 'min:0'],
            'estado_habitacion' => ['required', 'in:libre,ocupada,reservada,mantenimiento'],
            'descripcion' => ['nullable', 'string'],
            'imagen' => ['nullable', 'string'],
        ]);

        $habitacion->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Habitación actualizada correctamente.',
            'data' => $habitacion,
        ]);
    }

    public function destroy(Habitacion $habitacion)
    {
        $habitacion->update([
            'estado' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Habitación dada de baja correctamente.',
        ]);
    }
}