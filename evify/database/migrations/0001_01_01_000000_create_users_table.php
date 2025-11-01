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
        Schema::create('users', function (Blueprint $table) {
            $table->id()->comment('ID único del usuario');
            $table->string('name', 150)->comment('Nombre completo del usuario');
            $table->string('email', 150)->unique()->comment('Correo electrónico (debe ser único)');
            $table->string('password', 255)->comment('Contraseña encriptada (hash)');

            // Columnas faltantes de la autenticación de dos factores
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();

            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();

            // Columna faltante para habilitar la autenticación de dos factores
            $table->boolean('two_factor_enabled')->default(false);

            $table->string('telefono', 20)->nullable()->comment('Número de teléfono de contacto');
            $table->integer('edad')->nullable()->comment('Edad del usuario');
            $table->enum('sexo', ['masculino', 'femenino', 'otro'])->nullable()->comment('Sexo del usuario');
            $table->text('biografia')->nullable()->comment('Descripción personal o profesional del usuario');
            $table->decimal('latitud', 10, 8)->nullable()->comment('Latitud de la ubicación del usuario');
            $table->decimal('longitud', 11, 8)->nullable()->comment('Longitud de la ubicación del usuario');
            $table->string('direccion', 255)->nullable()->comment('Dirección física del usuario');
            $table->text('redes_sociales')->nullable()->comment('Enlaces a perfiles de redes sociales');
            $table->string('foto_perfil', 255)->nullable()->comment('URL de la imagen de perfil');
            
            // Columna faltante para el estado del usuario
            $table->enum('estado', ['activo', 'suspendido'])->default('activo')->comment('Estado del usuario');

            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};