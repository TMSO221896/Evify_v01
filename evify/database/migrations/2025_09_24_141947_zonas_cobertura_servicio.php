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
        Schema::create('zonas_cobertura_servicio', function (Blueprint $table) {
            $table->id('id_zona')->comment('ID único de la zona de cobertura');

            // Foreign key to servicio folio
            $table->string('fk_id_servicio', 6)
                ->comment('Folio del servicio asociado');
            $table->foreign('fk_id_servicio')
                ->references('id_servicio')
                ->on('servicios')
                ->onDelete('cascade');
            // Dirección completa para autocompletar
            $table->string('direccion')->comment('Dirección completa');

            $table->decimal('latitud', 10, 8)->comment('Latitud');
            $table->decimal('longitud', 11, 8)->comment('Longitud');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zonas_cobertura_servicio');
    }
};
