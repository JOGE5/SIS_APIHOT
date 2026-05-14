<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Habitacion;
use App\Models\Reservacion;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReservacionController extends Controller
{
    public function index(Request $request)
    {
        $query = Reservacion::with(['huesped', 'habitacion'])
            ->where('estado', 1);

        if ($request->filled('buscar')) {
            $query->where(function ($q) use ($request) {
                $q->where('codigo_reserva', 'like', '%' . $request->buscar . '%')
                  ->orWhereHas('huesped', function ($h) use ($request) {
                      $h->where('nombre', 'like', '%' . $request->buscar . '%')
                        ->orWhere('apellido', 'like', '%' . $request->buscar . '%')
                        ->orWhere('documento_identidad', 'like', '%' . $request->buscar . '%');
                  })
                  ->orWhereHas('habitacion', function ($ha) use ($request) {
                      $ha->where('numero', 'like', '%' . $request->buscar . '%')
                         ->orWhere('tipo', 'like', '%' . $request->buscar . '%');
                  });
            });
        }

        if ($request->filled('estado_reservacion')) {
            $query->where('estado_reservacion', $request->estado_reservacion);
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate(8),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'huesped_id' => ['required', 'exists:huespedes,id'],
            'habitacion_id' => ['required', 'exists:habitaciones,id'],
            'fecha_entrada' => ['required', 'date', 'after_or_equal:today'],
            'fecha_salida' => ['required', 'date', 'after:fecha_entrada'],
            'cantidad_personas' => ['required', 'integer', 'min:1'],
            'estado_reservacion' => ['required', 'in:pendiente,confirmada,cancelada,finalizada'],
        ]);

        $habitacion = Habitacion::findOrFail($request->habitacion_id);

        if ($request->cantidad_personas > $habitacion->capacidad) {
            return response()->json([
                'success' => false,
                'message' => 'La cantidad de personas supera la capacidad de la habitación.',
            ], 422);
        }

        if ($habitacion->estado_habitacion !== 'libre') {
            return response()->json([
                'success' => false,
                'message' => 'La habitación no está disponible para reservar.',
            ], 422);
        }

        $dias = now()->parse($request->fecha_entrada)->diffInDays(now()->parse($request->fecha_salida));
        $total = $dias * $habitacion->precio_noche;

        $reservacion = Reservacion::create([
            'codigo_reserva' => 'RES-' . strtoupper(Str::random(6)),
            'huesped_id' => $request->huesped_id,
            'habitacion_id' => $request->habitacion_id,
            'fecha_entrada' => $request->fecha_entrada,
            'fecha_salida' => $request->fecha_salida,
            'cantidad_personas' => $request->cantidad_personas,
            'total' => $total,
            'estado_reservacion' => $request->estado_reservacion,
            'estado' => 1,
        ]);

        if ($request->estado_reservacion === 'confirmada') {
            $habitacion->update([
                'estado_habitacion' => 'reservada',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Reservación registrada correctamente.',
            'data' => $reservacion->load(['huesped', 'habitacion']),
        ], 201);
    }

    public function show(Reservacion $reservacion)
    {
        if ($reservacion->estado != 1) {
            return response()->json([
                'success' => false,
                'message' => 'Reservación no encontrada.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $reservacion->load(['huesped', 'habitacion']),
        ]);
    }

    public function update(Request $request, Reservacion $reservacion)
    {
        $request->validate([
            'huesped_id' => ['required', 'exists:huespedes,id'],
            'habitacion_id' => ['required', 'exists:habitaciones,id'],
            'fecha_entrada' => ['required', 'date'],
            'fecha_salida' => ['required', 'date', 'after:fecha_entrada'],
            'cantidad_personas' => ['required', 'integer', 'min:1'],
            'estado_reservacion' => ['required', 'in:pendiente,confirmada,cancelada,finalizada'],
        ]);

        $habitacion = Habitacion::findOrFail($request->habitacion_id);

        if ($request->cantidad_personas > $habitacion->capacidad) {
            return response()->json([
                'success' => false,
                'message' => 'La cantidad de personas supera la capacidad de la habitación.',
            ], 422);
        }

        $dias = now()->parse($request->fecha_entrada)->diffInDays(now()->parse($request->fecha_salida));
        $total = $dias * $habitacion->precio_noche;

        $reservacion->update([
            'huesped_id' => $request->huesped_id,
            'habitacion_id' => $request->habitacion_id,
            'fecha_entrada' => $request->fecha_entrada,
            'fecha_salida' => $request->fecha_salida,
            'cantidad_personas' => $request->cantidad_personas,
            'total' => $total,
            'estado_reservacion' => $request->estado_reservacion,
        ]);

        if ($request->estado_reservacion === 'confirmada') {
            $habitacion->update([
                'estado_habitacion' => 'reservada',
            ]);
        }

        if (in_array($request->estado_reservacion, ['cancelada', 'finalizada'])) {
            $habitacion->update([
                'estado_habitacion' => 'libre',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Reservación actualizada correctamente.',
            'data' => $reservacion->load(['huesped', 'habitacion']),
        ]);
    }

    public function destroy(Reservacion $reservacion)
    {
        $reservacion->update([
            'estado' => 0,
            'estado_reservacion' => 'cancelada',
        ]);

        $reservacion->habitacion?->update([
            'estado_habitacion' => 'libre',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Reservación dada de baja correctamente.',
        ]);
    }
}