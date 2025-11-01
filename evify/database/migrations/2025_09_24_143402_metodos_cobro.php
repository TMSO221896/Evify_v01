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
        Schema::create('metodos_cobro', function (Blueprint $table) {
            $table->id('id_metodo_cobro')->comment('ID único del método de cobro');

            $table->foreignId('fk_id_user')
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('ID del usuario');

            $table->string('banco', 100)->comment('Nombre del banco');
            $table->string('clabe', 18)->unique()->comment('CLABE del banco');
            $table->string('titular', 150)->comment('Nombre del titular');
            $table->boolean('es_predeterminado')->default(false)->comment('¿Es el método de cobro predeterminado?');

            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metodos_cobro');
    }
};
