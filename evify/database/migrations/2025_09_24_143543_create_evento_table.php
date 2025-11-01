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
        Schema::create('evento', function (Blueprint $table) {
            // Use a 6-character alphanumeric primary key instead of auto-increment integer
            $table->string('id_evento', 6)->primary();
            $table->foreignId('fk_id_user')->constrained('users')->comment('Cliente dueño del evento');
            $table->string('nombre_evento', 150);
            $table->text('descripcion')->nullable();
            $table->date('fecha_evento');
            $table->time('hora_evento');
            $table->decimal('latitud_evento', 10, 8);
            $table->decimal('longitud_evento', 11, 8);
            $table->string('direccion', 255)->nullable();
            // Optional image path for the event
            $table->string('ruta_imagen', 255)->nullable();
            // Evento estado now restricted to 'encurso' or 'finalizado'
            $table->enum('estado', ['encurso','finalizado'])->default('encurso');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // If the solicitud_servicio table exists and has a FK to evento, drop the FK first
        if (Schema::hasTable('solicitud_servicio')) {
            try {
                // Find the foreign key constraint name in information_schema
                $database = DB::select('SELECT DATABASE() AS db')[0]->db ?? null;
                if ($database) {
                    $rows = DB::select(
                        'SELECT CONSTRAINT_NAME AS fk_name FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ?',
                        [$database, 'solicitud_servicio', 'fk_id_evento', 'evento']
                    );
                    if (!empty($rows)) {
                        foreach ($rows as $row) {
                            $fkName = $row->fk_name;
                            // Drop the foreign key by name
                            DB::statement("ALTER TABLE `solicitud_servicio` DROP FOREIGN KEY `{$fkName}`");
                        }
                    }
                }
            } catch (\Exception $e) {
                // If anything goes wrong trying to drop the FK by name, fall back to disabling foreign key checks
                try {
                    Schema::disableForeignKeyConstraints();
                    Schema::table('solicitud_servicio', function (Blueprint $table) {
                        // no-op: disabling constraints is enough for the drop that follows
                    });
                } catch (\Exception $e) {
                    // ignore
                } finally {
                    Schema::enableForeignKeyConstraints();
                }
            }
        }

        Schema::dropIfExists('evento');
    }
};
