<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('habitaciones', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();
            $table->string('tipo', 50);
            $table->integer('capacidad');
            $table->decimal('precio_noche', 10, 2);
            $table->enum('estado_habitacion', [
                'libre',
                'ocupada',
                'reservada',
                'mantenimiento'
            ])->default('libre');
            $table->text('descripcion')->nullable();
            $table->string('imagen')->nullable();
            $table->tinyInteger('estado')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habitaciones');
    }
};