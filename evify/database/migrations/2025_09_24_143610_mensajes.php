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
        Schema::create('mensajes', function (Blueprint $table) {
            $table->id('id_mensaje')->comment('ID único del mensaje');

            // solicitud_servicio.id_solicitud is now a string(6), use string here
            $table->string('fk_id_solicitud', 6)->comment('ID de la solicitud');
            $table->foreign('fk_id_solicitud')
                ->references('id_solicitud')
                ->on('solicitud_servicio')
                ->onDelete('cascade');

            $table->foreignId('fk_id_emisor')
                ->constrained('users')
                ->comment('ID del emisor');

            $table->foreignId('fk_id_receptor')
                ->constrained('users')
                ->comment('ID del receptor');

            $table->text('contenido')->comment('Contenido del mensaje');
            $table->boolean('leido')->default(false)->comment('¿El mensaje ha sido leído?');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mensajes');
    }
};
