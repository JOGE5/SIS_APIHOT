<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservaciones', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_reserva', 30)->unique();
            $table->foreignId('huesped_id')->constrained('huespedes')->cascadeOnDelete();
            $table->foreignId('habitacion_id')->constrained('habitaciones')->cascadeOnDelete();
            $table->date('fecha_entrada');
            $table->date('fecha_salida');
            $table->integer('cantidad_personas')->default(1);
            $table->decimal('total', 10, 2)->default(0);
            $table->enum('estado_reservacion', [
                'pendiente',
                'confirmada',
                'cancelada',
                'finalizada'
            ])->default('pendiente');
            $table->tinyInteger('estado')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservaciones');
    }
};