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
        Schema::create('certificaciones', function (Blueprint $table) {
            $table->id('id_certificacion')->comment('ID único de la certificación');

            $table->foreignId('fk_id_user')
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('ID del usuario propietario');

            $table->string('titulo', 150)->comment('Título de la certificación');
            $table->text('descripcion')->nullable()->comment('Descripción de la certificación');
            $table->string('archivo_url', 255)->nullable()->comment('URL del archivo de la certificación');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificaciones');
    }
};
