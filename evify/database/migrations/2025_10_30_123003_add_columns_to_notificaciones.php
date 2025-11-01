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
        Schema::table('notificaciones', function (Blueprint $table) {
            if (!Schema::hasColumn('notificaciones', 'fk_origen')) {
                $table->unsignedBigInteger('fk_origen')->nullable()->after('fk_id_user')->comment('ID del origen (por ejemplo el usuario que generó la notificación)');
            }
            if (!Schema::hasColumn('notificaciones', 'rol_origen')) {
                $table->string('rol_origen', 32)->nullable()->after('fk_origen')->comment('Rol desde el cual se originó la notificación (proveedor|anfitrion)');
            }
            if (!Schema::hasColumn('notificaciones', 'contador')) {
                $table->integer('contador')->default(1)->after('url_destino')->comment('Contador acumulado para notificaciones del mismo origen');
            }
            if (!Schema::hasColumn('notificaciones', 'datos')) {
                $table->json('datos')->nullable()->after('contador')->comment('Payload adicional (JSON)');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notificaciones', function (Blueprint $table) {
            if (Schema::hasColumn('notificaciones', 'datos')) $table->dropColumn('datos');
            if (Schema::hasColumn('notificaciones', 'contador')) $table->dropColumn('contador');
            if (Schema::hasColumn('notificaciones', 'rol_origen')) $table->dropColumn('rol_origen');
            if (Schema::hasColumn('notificaciones', 'fk_origen')) $table->dropColumn('fk_origen');
        });
    }
};
