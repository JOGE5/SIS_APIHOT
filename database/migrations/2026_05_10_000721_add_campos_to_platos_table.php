<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platos', function (Blueprint $table) {
            if (!Schema::hasColumn('platos', 'nombre')) {
                $table->string('nombre', 100)->after('id');
            }

            if (!Schema::hasColumn('platos', 'categoria')) {
                $table->string('categoria', 80)->after('nombre');
            }

            if (!Schema::hasColumn('platos', 'precio')) {
                $table->decimal('precio', 10, 2)->after('categoria');
            }

            if (!Schema::hasColumn('platos', 'descripcion')) {
                $table->text('descripcion')->nullable()->after('precio');
            }

            if (!Schema::hasColumn('platos', 'estado_plato')) {
                $table->enum('estado_plato', [
                    'disponible',
                    'no_disponible'
                ])->default('disponible')->after('descripcion');
            }

            if (!Schema::hasColumn('platos', 'imagen')) {
                $table->string('imagen')->nullable()->after('estado_plato');
            }

            if (!Schema::hasColumn('platos', 'estado')) {
                $table->tinyInteger('estado')->default(1)->after('imagen');
            }
        });
    }

    public function down(): void
    {
        Schema::table('platos', function (Blueprint $table) {
            $columnas = [
                'nombre',
                'categoria',
                'precio',
                'descripcion',
                'estado_plato',
                'imagen',
                'estado',
            ];

            foreach ($columnas as $columna) {
                if (Schema::hasColumn('platos', $columna)) {
                    $table->dropColumn($columna);
                }
            }
        });
    }
};