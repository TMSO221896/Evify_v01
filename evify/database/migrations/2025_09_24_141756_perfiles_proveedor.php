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
        Schema::create('perfiles_proveedor', function (Blueprint $table) {
            $table->id()->comment('ID único del perfil de proveedor');
            
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('ID del usuario al que pertenece este perfil');

            $table->string('empresa', 150)->nullable()->comment('Nombre de la empresa a la que pertenece (opcional)');
            $table->integer('anios_experiencia')->nullable()->comment('Años de experiencia del proveedor');
            $table->string('contacto_telefono', 20)->nullable()->comment('Número de teléfono de contacto del proveedor');
            $table->text('descripcion')->nullable()->comment('Descripción del proveedor');
            $table->enum('estado_verificacion', ['no_verificado', 'en_proceso', 'verificado'])
                ->default('no_verificado')
                ->comment('Estado de verificación');
            $table->timestamp('fecha_verificacion')->nullable()->comment('Fecha de verificación');
            $table->string('foto_empresa', 255)->nullable()->comment('URL de la imagen de la empresa');
            $table->string('sitio_web', 255)->nullable()->comment('URL del sitio web del proveedor');
            $table->decimal('latitud', 10, 8)->nullable()->comment('Latitud de la ubicación del proveedor');
            $table->decimal('longitud', 11, 8)->nullable()->comment('Longitud de la ubicación del proveedor');
            $table->string('direccion', 255)->nullable()->comment('Dirección física del proveedor');

            $table->foreignId('fk_id_politica_pago')
                ->nullable()
                ->constrained('catalogo_politicas_pago', 'id_politica_pago')
                ->nullOnDelete()
                ->comment('ID de la política de pago');

            $table->foreignId('fk_id_politica_cancelacion')
                ->nullable()
                ->constrained('catalogo_politicas_cancelacion', 'id_politica_cancelacion')
                ->nullOnDelete()
                ->comment('ID de la política de cancelación');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perfiles_proveedor');
    }
};
