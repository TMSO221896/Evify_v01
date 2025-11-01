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
        Schema::create('user_caracteristicas', function (Blueprint $table) {
            $table->id('id_user_caracteristica')->comment('ID único del registro de característica del usuario');

            $table->foreignId('fk_id_user')
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('ID del usuario');

            $table->foreignId('fk_id_caracteristica')
                ->constrained('caracteristicas', 'id_caracteristica')
                ->onDelete('cascade')
                ->comment('ID de la característica');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_caracteristicas');
    }
};

