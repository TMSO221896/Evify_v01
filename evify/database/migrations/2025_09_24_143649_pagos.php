<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id('id_pago')->comment('ID único del pago');

            // solicitud_servicio.id_solicitud is a string(6), use string here
            $table->string('fk_id_solicitud', 6)->comment('ID de la solicitud');
            $table->foreign('fk_id_solicitud')
                ->references('id_solicitud')
                ->on('solicitud_servicio');

            $table->foreignId('fk_id_user')
                ->constrained('users')
                ->comment('ID del usuario');

            $table->foreignId('fk_id_metodo_pago')
                ->constrained('metodos_pago', 'id_metodo_pago')
                ->comment('ID del método de pago');

            $table->decimal('monto', 10, 2)->comment('Monto del pago');
            $table->dateTime('fecha_pago')->default(DB::raw('CURRENT_TIMESTAMP'))->comment('Fecha del pago');

            $table->enum('estado_pago', ['pendiente','completado','fallido','reembolsado'])
                ->default('pendiente')
                ->comment('Estado del pago');

            $table->string('referencia_pago', 100)->nullable()->comment('Referencia del pago');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
