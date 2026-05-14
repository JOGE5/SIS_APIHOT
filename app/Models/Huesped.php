<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nombre
 * @property string $apellido
 * @property string $documento_identidad
 * @property string $telefono
 * @property string $correo
 * @property string|null $direccion
 * @property string $estado_huesped
 * @property int $estado
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Huesped extends Model
{
    protected $table = 'huespedes';

    protected $fillable = [
        'nombre',
        'apellido',
        'documento_identidad',
        'telefono',
        'correo',
        'direccion',
        'estado_huesped',
        'estado',
    ];

    public function reservaciones()
    {
        return $this->hasMany(Reservacion::class);
    }
}