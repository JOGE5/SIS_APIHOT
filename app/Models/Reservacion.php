<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservacion extends Model
{
    protected $table = 'reservaciones';

    protected $fillable = [
        'codigo_reserva',
        'huesped_id',
        'habitacion_id',
        'fecha_entrada',
        'fecha_salida',
        'cantidad_personas',
        'total',
        'estado_reservacion',
        'estado',
    ];

    public function huesped()
    {
        return $this->belongsTo(Huesped::class);
    }

    public function habitacion()
    {
        return $this->belongsTo(Habitacion::class);
    }
}