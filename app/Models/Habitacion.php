<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $numero
 * @property string $tipo
 * @property int $capacidad
 * @property float $precio_noche
 * @property string $estado_habitacion
 * @property string|null $descripcion
 * @property string|null $imagen
 * @property int $estado
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Habitacion extends Model
{
    protected $table = 'habitaciones';

    protected $fillable = [
        'numero',
        'tipo',
        'capacidad',
        'precio_noche',
        'estado_habitacion',
        'descripcion',
        'imagen',
        'estado',
    ];

    public function reservaciones()
    {
        return $this->hasMany(Reservacion::class);
    }
}