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
        Schema::create('catalogo_politicas_cancelacion', function (Blueprint $table) {
            $table->id('id_politica_cancelacion')->comment('ID único de la política de cancelación');
            $table->string('nombre', 150)->comment('Nombre de la política de cancelación');
            $table->integer('dias_anticipacion_minimos')->comment('Días de anticipación mínimos para la cancelación');
            $table->integer('porcentaje_reembolso')->comment('Porcentaje de reembolso en caso de cancelación');
            $table->text('descripcion')->nullable()->comment('Descripción de la política de cancelación');
            $table->enum('estado', ['activo', 'inactivo'])->default('activo')->comment('Estado de la política de cancelación');
            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalogo_politicas_cancelacion');
    }
};

