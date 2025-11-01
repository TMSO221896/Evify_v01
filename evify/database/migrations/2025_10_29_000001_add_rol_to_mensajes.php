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
        Schema::table('mensajes', function (Blueprint $table) {
            // Add a role/context column so messages can be scoped per dashboard role
            if (!Schema::hasColumn('mensajes', 'rol')) {
                $table->string('rol', 20)->nullable()->after('fk_id_solicitud')->comment('Contexto de rol: proveedor|anfitrion');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mensajes', function (Blueprint $table) {
            if (Schema::hasColumn('mensajes', 'rol')) {
                $table->dropColumn('rol');
            }
        });
    }
};
