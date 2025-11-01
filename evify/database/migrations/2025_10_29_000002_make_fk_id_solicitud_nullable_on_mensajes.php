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
        // Drop FK, make column nullable, re-add FK allowing null

        Schema::table('mensajes', function (Blueprint $table) {
            // drop foreign key if exists
            try {
                $table->dropForeign(['fk_id_solicitud']);
            } catch (\Exception $e) {
                // ignore if FK name differs or not present
            }
        });

        // Modify column to nullable
        DB::statement('ALTER TABLE `mensajes` MODIFY `fk_id_solicitud` varchar(6) NULL');

        // Recreate foreign key (nullable allowed)
        Schema::table('mensajes', function (Blueprint $table) {
            try {
                $table->foreign('fk_id_solicitud')->references('id_solicitud')->on('solicitud_servicio')->onDelete('cascade');
            } catch (\Exception $e) {
                // ignore if cannot add
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // revert to NOT NULL (may fail if null values exist)
        DB::statement('ALTER TABLE `mensajes` MODIFY `fk_id_solicitud` varchar(6) NOT NULL');
        Schema::table('mensajes', function (Blueprint $table) {
            try {
                $table->foreign('fk_id_solicitud')->references('id_solicitud')->on('solicitud_servicio')->onDelete('cascade');
            } catch (\Exception $e) {}
        });
    }
};
