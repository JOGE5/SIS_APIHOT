<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Huesped;
use Illuminate\Http\Request;

class HuespedController extends Controller
{
    public function index(Request $request)
    {
        $query = Huesped::where('estado', 1);

        if ($request->filled('buscar')) {
            $query->where(function ($q) use ($request) {
                $q->where('nombre', 'like', '%' . $request->buscar . '%')
                  ->orWhere('apellido', 'like', '%' . $request->buscar . '%')
                  ->orWhere('documento_identidad', 'like', '%' . $request->buscar . '%')
                  ->orWhere('telefono', 'like', '%' . $request->buscar . '%')
                  ->orWhere('correo', 'like', '%' . $request->buscar . '%');
            });
        }

        if ($request->filled('estado_huesped')) {
            $query->where('estado_huesped', $request->estado_huesped);
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate(8),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'documento_identidad' => ['required', 'string', 'max:30', 'unique:huespedes,documento_identidad'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:100'],
            'direccion' => ['nullable', 'string', 'max:150'],
            'estado_huesped' => ['required', 'in:activo,inactivo,pendiente'],
        ]);

        $huesped = Huesped::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Huésped registrado correctamente.',
            'data' => $huesped,
        ], 201);
    }

    public function show(Huesped $huesped)
    {
        if ($huesped->estado != 1) {
            return response()->json([
                'success' => false,
                'message' => 'Huésped no encontrado.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $huesped,
        ]);
    }

    public function update(Request $request, Huesped $huesped)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'documento_identidad' => ['required', 'string', 'max:30', 'unique:huespedes,documento_identidad,' . $huesped->id],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:100'],
            'direccion' => ['nullable', 'string', 'max:150'],
            'estado_huesped' => ['required', 'in:activo,inactivo,pendiente'],
        ]);

        $huesped->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Huésped actualizado correctamente.',
            'data' => $huesped,
        ]);
    }

    public function destroy(Huesped $huesped)
    {
        $huesped->update([
            'estado' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Huésped dado de baja correctamente.',
        ]);
    }
}