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
        Schema::create('metodos_pago', function (Blueprint $table) {
            $table->id('id_metodo_pago')->comment('ID único del método de pago');

            $table->foreignId('fk_id_user')
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('ID del usuario');

            $table->enum('tipo_pago', ['tarjeta_credito','tarjeta_debito','paypal','transferencia'])
                ->comment('Tipo de pago');

            $table->enum('estado_pago', ['activo','inactivo'])
                ->default('activo')
                ->comment('Estado del pago');

            $table->string('titular', 150)->nullable()->comment('Nombre del titular');
            $table->string('numero_cuenta', 50)->nullable()->comment('Número de cuenta');
            $table->string('banco', 100)->nullable()->comment('Nombre del banco');
            $table->date('fecha_vencimiento')->nullable()->comment('Fecha de vencimiento');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metodos_pago');
    }
};
