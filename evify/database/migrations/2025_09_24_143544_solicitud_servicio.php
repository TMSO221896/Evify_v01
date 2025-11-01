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
        Schema::create('solicitud_servicio', function (Blueprint $table) {
            // Use 6-character alphanumeric primary key for solicitudes
            $table->string('id_solicitud', 6)->primary()->comment('ID único de la solicitud');

            // Foreign key to evento (string 6)
            $table->string('fk_id_evento', 6)->comment('ID del evento asociado');
            $table->foreign('fk_id_evento')
                ->references('id_evento')
                ->on('evento')
                ->onDelete('cascade');

            // Foreign key to servicio (folio string of length 6)
            $table->string('fk_id_servicio', 6)->comment('Folio del servicio asociado');
            $table->foreign('fk_id_servicio')
                ->references('id_servicio')
                ->on('servicios');

            $table->integer('cantidad')->default(1)->comment('Cantidad solicitada');
            $table->decimal('subtotal', 10, 2)->comment('Subtotal');

            $table->enum('tipo_cotizacion', ['reservacion', 'cotizacion'])
                ->comment('Tipo de cotización');

            $table->enum('estado', ['cotizando', 'aceptada', 'rechazada', 'en_progreso', 'finalizado', 'cancelado'])
                ->default('cotizando')
                ->comment('Estado de la solicitud');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('solicitud_servicio');
    }
};
