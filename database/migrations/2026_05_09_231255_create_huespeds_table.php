<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('huespedes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80);
            $table->string('apellido', 80);
            $table->string('documento_identidad', 30)->unique();
            $table->string('telefono', 30)->nullable();
            $table->string('correo', 100)->nullable();
            $table->string('direccion', 150)->nullable();
            $table->enum('estado_huesped', [
                'activo',
                'inactivo',
                'pendiente'
            ])->default('activo');
            $table->tinyInteger('estado')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('huespedes');
    }
};