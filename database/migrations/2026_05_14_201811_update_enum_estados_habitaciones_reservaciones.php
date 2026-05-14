<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Actualizar enum de habitaciones
        DB::statement("ALTER TABLE habitaciones MODIFY COLUMN estado_habitacion ENUM('libre', 'ocupada', 'reservada', 'mantenimiento', 'limpieza') DEFAULT 'libre'");

        // Actualizar enum de reservaciones
        DB::statement("ALTER TABLE reservaciones MODIFY COLUMN estado_reservacion ENUM('pendiente', 'confirmada', 'en_curso', 'cancelada', 'finalizada') DEFAULT 'pendiente'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revertir enum de habitaciones
        DB::statement("ALTER TABLE habitaciones MODIFY COLUMN estado_habitacion ENUM('libre', 'ocupada', 'reservada', 'mantenimiento') DEFAULT 'libre'");

        // Revertir enum de reservaciones
        DB::statement("ALTER TABLE reservaciones MODIFY COLUMN estado_reservacion ENUM('pendiente', 'confirmada', 'cancelada', 'finalizada') DEFAULT 'pendiente'");
    }
};
