<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Habitacion;
use App\Models\Huesped;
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
            'estado_reservacion' => ['required', 'in:pendiente,confirmada,en_curso,cancelada,finalizada'],
        ]);

        $habitacion = Habitacion::findOrFail($request->habitacion_id);

        if ($habitacion->estado != 1) {
            return response()->json([
                'success' => false,
                'message' => 'La habitación está dada de baja.',
            ], 422);
        }

        if ($request->cantidad_personas > $habitacion->capacidad) {
            return response()->json([
                'success' => false,
                'message' => 'La cantidad de personas supera la capacidad de la habitación.',
            ], 422);
        }

        // Validar solapamiento de fechas
        $solapamiento = Reservacion::where('habitacion_id', $request->habitacion_id)
            ->where('estado', 1)
            ->whereIn('estado_reservacion', ['pendiente', 'confirmada', 'en_curso'])
            ->where(function ($query) use ($request) {
                $query->whereBetween('fecha_entrada', [$request->fecha_entrada, $request->fecha_salida])
                      ->orWhereBetween('fecha_salida', [$request->fecha_entrada, $request->fecha_salida])
                      ->orWhere(function ($q) use ($request) {
                          $q->where('fecha_entrada', '<=', $request->fecha_entrada)
                            ->where('fecha_salida', '>=', $request->fecha_salida);
                      });
            })
            ->exists();

        if ($solapamiento) {
            return response()->json([
                'success' => false,
                'message' => 'La habitación ya tiene una reservación en ese rango de fechas.',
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

        // Actualizar estado de habitación según reservación
        if (in_array($request->estado_reservacion, ['confirmada', 'en_curso'])) {
            $habitacion->update(['estado_habitacion' => 'ocupada']);
        } elseif ($request->estado_reservacion === 'pendiente') {
            $habitacion->update(['estado_habitacion' => 'reservada']);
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
            'estado_reservacion' => ['required', 'in:pendiente,confirmada,en_curso,cancelada,finalizada'],
        ]);

        $habitacion = Habitacion::findOrFail($request->habitacion_id);

        if ($habitacion->estado != 1) {
            return response()->json([
                'success' => false,
                'message' => 'La habitación está dada de baja.',
            ], 422);
        }

        if ($request->cantidad_personas > $habitacion->capacidad) {
            return response()->json([
                'success' => false,
                'message' => 'La cantidad de personas supera la capacidad de la habitación.',
            ], 422);
        }

        // Validar solapamiento si cambió habitación o fechas
        if ($request->habitacion_id != $reservacion->habitacion_id ||
            $request->fecha_entrada != $reservacion->fecha_entrada ||
            $request->fecha_salida != $reservacion->fecha_salida) {

            $solapamiento = Reservacion::where('habitacion_id', $request->habitacion_id)
                ->where('estado', 1)
                ->where('id', '!=', $reservacion->id)
                ->whereIn('estado_reservacion', ['pendiente', 'confirmada', 'en_curso'])
                ->where(function ($query) use ($request) {
                    $query->whereBetween('fecha_entrada', [$request->fecha_entrada, $request->fecha_salida])
                          ->orWhereBetween('fecha_salida', [$request->fecha_entrada, $request->fecha_salida])
                          ->orWhere(function ($q) use ($request) {
                              $q->where('fecha_entrada', '<=', $request->fecha_entrada)
                                ->where('fecha_salida', '>=', $request->fecha_salida);
                          });
                })
                ->exists();

            if ($solapamiento) {
                return response()->json([
                    'success' => false,
                    'message' => 'La habitación ya tiene una reservación en ese rango de fechas.',
                ], 422);
            }
        }

        $dias = now()->parse($request->fecha_entrada)->diffInDays(now()->parse($request->fecha_salida));
        $total = $dias * $habitacion->precio_noche;

        $estadoAnterior = $reservacion->estado_reservacion;
        $habitacionAnterior = $reservacion->habitacion;

        $reservacion->update([
            'huesped_id' => $request->huesped_id,
            'habitacion_id' => $request->habitacion_id,
            'fecha_entrada' => $request->fecha_entrada,
            'fecha_salida' => $request->fecha_salida,
            'cantidad_personas' => $request->cantidad_personas,
            'total' => $total,
            'estado_reservacion' => $request->estado_reservacion,
        ]);

        // Actualizar estado de habitación anterior si cambió
        if ($habitacionAnterior->id != $habitacion->id) {
            $this->actualizarEstadoHabitacion($habitacionAnterior);
        }

        // Actualizar estado de habitación actual
        $this->actualizarEstadoHabitacion($habitacion);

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

    private function actualizarEstadoHabitacion(Habitacion $habitacion)
    {
        $reservacionesActivas = $habitacion->reservaciones()
            ->where('estado', 1)
            ->whereIn('estado_reservacion', ['pendiente', 'confirmada', 'en_curso'])
            ->where('fecha_salida', '>=', now()->toDateString())
            ->exists();

        if ($reservacionesActivas) {
            $tieneEnCurso = $habitacion->reservaciones()
                ->where('estado', 1)
                ->where('estado_reservacion', 'en_curso')
                ->where('fecha_salida', '>=', now()->toDateString())
                ->exists();

            $habitacion->update([
                'estado_habitacion' => $tieneEnCurso ? 'ocupada' : 'reservada'
            ]);
        } else {
            $habitacion->update(['estado_habitacion' => 'libre']);
        }
    }

    public function huespedIndex(Request $request)
    {
        $user = $request->user();
        $huesped = Huesped::where('correo', $user->email)->first();

        if (!$huesped) {
            return response()->json([
                'success' => false,
                'message' => 'Huésped no encontrado.',
            ], 404);
        }

        $reservaciones = Reservacion::with(['habitacion'])
            ->where('huesped_id', $huesped->id)
            ->where('estado', 1)
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $reservaciones,
        ]);
    }

    public function huespedStore(Request $request)
    {
        $user = $request->user();
        $huesped = Huesped::where('correo', $user->email)->first();

        if (!$huesped) {
            return response()->json([
                'success' => false,
                'message' => 'Huésped no encontrado.',
            ], 404);
        }

        $request->validate([
            'habitacion_id' => ['required', 'exists:habitaciones,id'],
            'fecha_entrada' => ['required', 'date', 'after_or_equal:today'],
            'fecha_salida' => ['required', 'date', 'after:fecha_entrada'],
            'cantidad_personas' => ['required', 'integer', 'min:1'],
        ]);

        $habitacion = Habitacion::findOrFail($request->habitacion_id);

        if ($habitacion->estado != 1) {
            return response()->json([
                'success' => false,
                'message' => 'La habitación está dada de baja.',
            ], 422);
        }

        if ($request->cantidad_personas > $habitacion->capacidad) {
            return response()->json([
                'success' => false,
                'message' => 'La cantidad de personas supera la capacidad de la habitación.',
            ], 422);
        }

        // Validar solapamiento
        $solapamiento = Reservacion::where('habitacion_id', $request->habitacion_id)
            ->where('estado', 1)
            ->whereIn('estado_reservacion', ['pendiente', 'confirmada', 'en_curso'])
            ->where(function ($query) use ($request) {
                $query->whereBetween('fecha_entrada', [$request->fecha_entrada, $request->fecha_salida])
                      ->orWhereBetween('fecha_salida', [$request->fecha_entrada, $request->fecha_salida])
                      ->orWhere(function ($q) use ($request) {
                          $q->where('fecha_entrada', '<=', $request->fecha_entrada)
                            ->where('fecha_salida', '>=', $request->fecha_salida);
                      });
            })
            ->exists();

        if ($solapamiento) {
            return response()->json([
                'success' => false,
                'message' => 'La habitación no está disponible en esas fechas.',
            ], 422);
        }

        $dias = now()->parse($request->fecha_entrada)->diffInDays(now()->parse($request->fecha_salida));
        $total = $dias * $habitacion->precio_noche;

        $reservacion = Reservacion::create([
            'codigo_reserva' => 'RES-' . strtoupper(Str::random(6)),
            'huesped_id' => $huesped->id,
            'habitacion_id' => $request->habitacion_id,
            'fecha_entrada' => $request->fecha_entrada,
            'fecha_salida' => $request->fecha_salida,
            'cantidad_personas' => $request->cantidad_personas,
            'total' => $total,
            'estado_reservacion' => 'pendiente',
            'estado' => 1,
        ]);

        $habitacion->update(['estado_habitacion' => 'reservada']);

        return response()->json([
            'success' => true,
            'message' => 'Solicitud de reserva enviada correctamente.',
            'data' => $reservacion->load(['habitacion']),
        ], 201);
    }

    public function huespedCancelar(Request $request, Reservacion $reservacion)
    {
        $user = $request->user();
        $huesped = Huesped::where('correo', $user->email)->first();

        if (!$huesped || $reservacion->huesped_id != $huesped->id) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado.',
            ], 403);
        }

        if ($reservacion->estado_reservacion !== 'pendiente') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden cancelar reservaciones pendientes.',
            ], 422);
        }

        $reservacion->update([
            'estado_reservacion' => 'cancelada',
        ]);

        $this->actualizarEstadoHabitacion($reservacion->habitacion);

        return response()->json([
            'success' => true,
            'message' => 'Reservación cancelada correctamente.',
        ]);
    }
}