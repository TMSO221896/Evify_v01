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
        Schema::create('user_idiomas', function (Blueprint $table) {
            $table->id('id_user_idioma')->comment('ID único del registro de idioma del usuario');

            $table->foreignId('fk_id_user')
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('ID del usuario');

            $table->foreignId('fk_id_idioma')
                ->constrained('idiomas', 'id_idioma')
                ->onDelete('cascade')
                ->comment('ID del idioma');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_idiomas');
    }
};
