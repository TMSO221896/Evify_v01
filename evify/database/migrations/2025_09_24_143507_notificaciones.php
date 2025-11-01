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
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id('id_notificacion')->comment('ID único de la notificación');

            $table->foreignId('fk_id_user')
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('ID del usuario');

            $table->enum('tipo', [
                'nueva_solicitud',
                'estado_solicitud',
                'nuevo_mensaje',
                'pago_confirmado',
                'nueva_calificacion'
            ])->comment('Tipo de notificación');

            $table->string('mensaje', 255)->comment('Mensaje de la notificación');
            $table->string('url_destino', 255)->nullable()->comment('URL de destino de la notificación');
            $table->boolean('leido')->default(false)->comment('¿La notificación ha sido leída?');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};
