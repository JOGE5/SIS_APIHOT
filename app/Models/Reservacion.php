<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $codigo_reserva
 * @property int $huesped_id
 * @property int $habitacion_id
 * @property string $fecha_entrada
 * @property string $fecha_salida
 * @property int $cantidad_personas
 * @property float $total
 * @property string $estado_reservacion
 * @property int $estado
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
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