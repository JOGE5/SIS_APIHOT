<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plato extends Model
{
    protected $table = 'platos';

    protected $fillable = [
        'nombre',
        'categoria',
        'precio',
        'descripcion',
        'estado_plato',
        'imagen',
        'estado',
    ];
}