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
        Schema::create('favoritos', function (Blueprint $table) {
            $table->id('id_favorito')->comment('ID único del favorito');

            $table->foreignId('fk_id_user')
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('ID del usuario');

            // Foreign key to servicio folio de 6 caracteres
            $table->string('fk_id_servicio', 6)
                ->comment('Folio del servicio asociado');
            $table->foreign('fk_id_servicio')
                ->references('id_servicio')
                ->on('servicios')
                ->onDelete('cascade');

            $table->string('nombre_coleccion', 150)
                ->default('Mis favoritos')
                ->comment('Nombre de la colección');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('favoritos');
    }
};
