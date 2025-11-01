<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            $table->unsignedBigInteger('fk_id_perfil_proveedor')->nullable()->after('fk_id_user')->comment('Referencia al perfil proveedor (perfiles_proveedor.id)');
            // add foreign key if perfiles_proveedor exists
            if (Schema::hasTable('perfiles_proveedor')) {
                $table->foreign('fk_id_perfil_proveedor')->references('id')->on('perfiles_proveedor')->onDelete('set null');
            }
        });

        // Backfill fk_id_perfil_proveedor from perfiles_proveedor.user_id = servicios.fk_id_user
        if (Schema::hasTable('perfiles_proveedor')) {
            $rows = DB::table('servicios')->select('id_servicio', 'fk_id_user')->get();
            foreach ($rows as $r) {
                $perfilId = DB::table('perfiles_proveedor')->where('user_id', $r->fk_id_user)->value('id');
                if (!$perfilId) {
                    // create a minimal perfil if missing
                    $perfilId = DB::table('perfiles_proveedor')->insertGetId([
                        'user_id' => $r->fk_id_user,
                        'empresa' => null,
                        'anios_experiencia' => null,
                        'contacto_telefono' => null,
                        'descripcion' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                DB::table('servicios')->where('id_servicio', $r->id_servicio)->update(['fk_id_perfil_proveedor' => $perfilId]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            if (Schema::hasColumn('servicios', 'fk_id_perfil_proveedor')) {
                // drop foreign if exists
                try { $table->dropForeign(['fk_id_perfil_proveedor']); } catch (\Exception $e) { /* ignore */ }
                $table->dropColumn('fk_id_perfil_proveedor');
            }
        });
    }
};
