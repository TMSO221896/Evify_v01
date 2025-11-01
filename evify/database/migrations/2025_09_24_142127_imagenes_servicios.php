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
        Schema::create('imagenes_servicios', function (Blueprint $table) {
            $table->id('id_imagen')->comment('ID único de la imagen');

            // Foreign key to servicio folio
            $table->string('fk_id_servicio', 6)
                ->comment('ID del servicio asociado');
            $table->foreign('fk_id_servicio')
                ->references('id_servicio')
                ->on('servicios')
                ->onDelete('cascade');

            $table->string('url_imagen', 255)->comment('URL de la imagen');
            $table->text('descripcion')->nullable()->comment('Descripción de la imagen');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('imagenes_servicios');
    }
};
