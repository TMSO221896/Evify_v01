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
        Schema::create('servicios', function (Blueprint $table) {
            // ID del servicio como folio aleatorio de 6 caracteres
            $table->string('id_servicio', 6)->primary()->comment('Folio aleatorio de servicio');

            $table->foreignId('fk_id_categoria')
                ->constrained('categorias', 'id_categoria')
                ->comment('ID de la categoría del servicio');

            $table->foreignId('fk_id_user')
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('ID del usuario proveedor que ofrece el servicio');

            $table->string('nombre', 150)->comment('Nombre del servicio');
            $table->text('descripcion')->comment('Descripción del servicio');
            $table->enum('estado', ['activo', 'inactivo', 'en_revision'])
                ->default('en_revision')
                ->comment('Estado del servicio');
            $table->enum('tipo_cotizacion', ['por_invitados', 'por_horas'])->comment('Tipo de cotización');
            $table->decimal('precio', 10, 2)->comment('Precio del servicio');
            $table->integer('anticipacion_valor')->comment('Valor de anticipación requerido para reservas');
            $table->enum('anticipacion_unidad', ['dias', 'semanas', 'meses'])->comment('Unidad de anticipación');
            $table->integer('recuperacion_valor')->nullable()->comment('Valor de tiempo para recuperación entre eventos');
            $table->enum('recuperacion_unidad', ['dias', 'semanas', 'meses'])->nullable();
            $table->integer('eventos_simultaneos')->default(1)->comment('Número de eventos que puede manejar al mismo tiempo');
            $table->boolean('incluye_transporte')->default(false);
            $table->integer('invitados_min')->nullable()->comment('Número mínimo de invitados');
            $table->integer('invitados_max')->nullable()->comment('Número máximo de invitados');
            $table->integer('duracion_fija_horas')->nullable()->comment('Duración fija en horas');
            $table->integer('duracion_min_horas')->nullable()->comment('Duración mínima en horas');
            $table->integer('duracion_max_horas')->nullable()->comment('Duración máxima en horas');
            $table->decimal('calificacion', 2, 1)->default(0)->comment('Calificación del servicio');
            $table->integer('total_reservas')->default(0)->comment('Total de reservas realizadas');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('servicios');
    }
};
