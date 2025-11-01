<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('configuracion_general', function (Blueprint $table) {
            $table->increments('id_configuracion')->comment('ID único de la configuración');
            $table->text('nombre_sitio')->comment('Nombre del sitio');
            $table->text('logo')->nullable()->comment('URL del logo del sitio');
            $table->decimal('comision_plataforma', 5, 2)->comment('Comisión de la plataforma en porcentaje');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('configuracion_general');
    }
};
