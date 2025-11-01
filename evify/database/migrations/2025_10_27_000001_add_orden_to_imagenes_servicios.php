<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('imagenes_servicios', function (Blueprint $table) {
            $table->integer('orden')->default(0)->after('descripcion');
        });

        // Backfill orden por servicio
        $imagenes = DB::table('imagenes_servicios')
            ->select('id_imagen', 'fk_id_servicio')
            ->orderBy('fk_id_servicio')
            ->orderBy('id_imagen')
            ->get();

        $currentServicio = null;
        $i = 0;
        foreach ($imagenes as $img) {
            if ($currentServicio !== $img->fk_id_servicio) {
                $currentServicio = $img->fk_id_servicio;
                $i = 0;
            }
            DB::table('imagenes_servicios')->where('id_imagen', $img->id_imagen)->update(['orden' => $i]);
            $i++;
        }
    }

    public function down(): void
    {
        Schema::table('imagenes_servicios', function (Blueprint $table) {
            $table->dropColumn('orden');
        });
    }
};
