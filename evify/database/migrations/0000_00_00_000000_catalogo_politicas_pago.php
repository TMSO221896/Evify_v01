<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('catalogo_politicas_pago', function (Blueprint $table) {
            $table->id('id_politica_pago')->comment('ID único de la política de pago');
            $table->string('nombre', 150)->comment('Nombre de la política de pago');
            $table->text('descripcion')->nullable()->comment('Descripción de la política de pago');
            $table->enum('estado', ['activo', 'inactivo'])->default('activo')->comment('Estado de la política de pago');
            $table->timestamps(); // created_at y updated_at manejados por Laravel
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalogo_politicas_pago');
    }
};

