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
        Schema::create('opiniones_servicio', function (Blueprint $table) {
            $table->id('id_opinion_servicio')->comment('ID único de la opinión del servicio');

            // solicitud_servicio.id_solicitud is a string(6), use string here
            $table->string('fk_id_solicitud', 6)->comment('ID de la solicitud');
            $table->foreign('fk_id_solicitud')
                ->references('id_solicitud')
                ->on('solicitud_servicio');

            $table->foreignId('fk_id_user')
                ->constrained('users')
                ->comment('ID del usuario');

            $table->unsignedTinyInteger('calificacion')->comment('Calificación del servicio (1-5)');
            $table->text('comentario')->nullable()->comment('Comentario sobre el servicio');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opiniones_servicio');
    }
};
