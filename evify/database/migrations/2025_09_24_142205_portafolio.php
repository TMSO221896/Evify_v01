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
        Schema::create('portafolio', function (Blueprint $table) {
            $table->id('id_portafolio')->comment('ID único del portafolio');

            $table->foreignId('fk_id_user')
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('ID del usuario propietario');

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
        Schema::dropIfExists('portafolio');
    }
};
