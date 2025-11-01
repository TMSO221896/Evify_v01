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
        Schema::create('posts', function (Blueprint $table) {
            $table->id('id_post')->comment('ID único del post');

            $table->foreignId('fk_id_user_admin')
                ->constrained('users')
                ->comment('ID del usuario administrador');

            $table->string('titulo', 255)->comment('Título del post');
            $table->mediumText('contenido')->comment('Contenido del post');
            $table->string('url_imagen_portada', 255)->nullable()->comment('URL de la imagen de portada');
            $table->enum('estado', ['borrador', 'publicado', 'archivado'])
                ->default('borrador')
                ->comment('Estado del post');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
