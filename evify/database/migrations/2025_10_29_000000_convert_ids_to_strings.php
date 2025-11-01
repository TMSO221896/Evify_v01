<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * This migration attempts to convert existing integer PKs and FKs to string(6) without
     * dropping data. It will:
     *  - drop foreign key constraints referencing the affected columns
     *  - convert column types for `evento.id_evento`, `solicitud_servicio.id_solicitud`,
     *    and related FK columns to VARCHAR(6)
     *  - re-create necessary foreign key constraints
     *
     * IMPORTANT: Make a DB backup before running. This operation touches PKs and FKs.
     */
    public function up(): void
    {
        // start transaction if not already in one (some MySQL setups may not support nested)
        $pdo = DB::getPdo();
        $transactionStarted = false;
        if ($pdo && method_exists($pdo, 'inTransaction') && !$pdo->inTransaction()) {
            DB::beginTransaction();
            $transactionStarted = true;
        }

        try {
            // Disable FK checks for the operation
            Schema::disableForeignKeyConstraints();

            // 1) Drop foreign keys that reference evento.id_evento and solicitud_servicio.id_solicitud
            $database = DB::select('SELECT DATABASE() AS db')[0]->db ?? null;

            if ($database) {
                // Drop FKs referencing solicitud_servicio.id_solicitud
                $rows = DB::select(
                    'SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME = ? AND REFERENCED_COLUMN_NAME = ?',
                    [$database, 'solicitud_servicio', 'id_solicitud']
                );
                foreach ($rows as $row) {
                    $table = $row->TABLE_NAME;
                    $fk = $row->CONSTRAINT_NAME;
                    DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fk}`");
                }

                // Drop FKs referencing evento.id_evento
                $rows2 = DB::select(
                    'SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME = ? AND REFERENCED_COLUMN_NAME = ?',
                    [$database, 'evento', 'id_evento']
                );
                foreach ($rows2 as $row) {
                    $table = $row->TABLE_NAME;
                    $fk = $row->CONSTRAINT_NAME;
                    DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fk}`");
                }
            }

            // 2) Modify `evento.id_evento` from INT AUTO_INCREMENT PRIMARY to VARCHAR(6) PRIMARY
            // Check existing primary key columns for `evento` and drop it if it doesn't match `id_evento`.
            $pkCols = DB::select(
                'SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = "PRIMARY"',
                [$database, 'evento']
            );

            $pkColumnNames = array_map(fn($r) => $r->COLUMN_NAME, $pkCols);

            if (count($pkColumnNames) === 1 && $pkColumnNames[0] === 'id_evento') {
                // primary key already on id_evento — nothing to drop
            } elseif (count($pkColumnNames) > 0) {
                // primary key exists on other column(s) — drop it so we can recreate on id_evento
                DB::statement('ALTER TABLE `evento` DROP PRIMARY KEY');
            }

            // Modify column type (this will convert numeric values to strings)
            DB::statement('ALTER TABLE `evento` MODIFY `id_evento` VARCHAR(6) NOT NULL');

            // Add primary key on id_evento if not present
            $pkColsAfter = DB::select(
                'SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = "PRIMARY"',
                [$database, 'evento']
            );
            $pkNamesAfter = array_map(fn($r) => $r->COLUMN_NAME, $pkColsAfter);
            if (!(count($pkNamesAfter) === 1 && $pkNamesAfter[0] === 'id_evento')) {
                DB::statement('ALTER TABLE `evento` ADD PRIMARY KEY (`id_evento`)');
            }

            // Add new column ruta_imagen to evento if it doesn't already exist
            if (!Schema::hasColumn('evento', 'ruta_imagen')) {
                DB::statement('ALTER TABLE `evento` ADD COLUMN `ruta_imagen` VARCHAR(255) NULL');
            }

            // Normalize existing estado values and restrict enum to only ('encurso','finalizado')
            if (Schema::hasColumn('evento', 'estado')) {
                // To avoid ENUM truncation warnings, first convert the column to VARCHAR, update values, then set ENUM
                DB::statement("ALTER TABLE `evento` MODIFY `estado` VARCHAR(20) NULL");

                // Map any existing non-conforming estado to 'encurso' (assumption: non-final states become 'encurso')
                DB::statement("UPDATE `evento` SET `estado` = 'encurso' WHERE `estado` NOT IN ('encurso','finalizado') OR `estado` IS NULL");

                // Now modify column to new ENUM - default 'encurso'
                DB::statement("ALTER TABLE `evento` MODIFY `estado` ENUM('encurso','finalizado') NOT NULL DEFAULT 'encurso'");
            }

            // 3) Modify `solicitud_servicio` id_solicitud and fk_id_evento
            // Check existing primary key columns for `solicitud_servicio` and drop it if it doesn't match `id_solicitud`.
            $pkColsSolic = DB::select(
                'SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = "PRIMARY"',
                [$database, 'solicitud_servicio']
            );
            $pkSolicNames = array_map(fn($r) => $r->COLUMN_NAME, $pkColsSolic);

            if (count($pkSolicNames) === 1 && $pkSolicNames[0] === 'id_solicitud') {
                // already primary on id_solicitud
            } elseif (count($pkSolicNames) > 0) {
                DB::statement('ALTER TABLE `solicitud_servicio` DROP PRIMARY KEY');
            }

            // Modify id_solicitud to VARCHAR(6) NOT NULL (existing numeric values will become strings)
            DB::statement('ALTER TABLE `solicitud_servicio` MODIFY `id_solicitud` VARCHAR(6) NOT NULL');

            // Modify fk_id_evento to VARCHAR(6)
            DB::statement('ALTER TABLE `solicitud_servicio` MODIFY `fk_id_evento` VARCHAR(6) NOT NULL');

            // Add primary key on id_solicitud if not present
            $pkColsSolicAfter = DB::select(
                'SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = "PRIMARY"',
                [$database, 'solicitud_servicio']
            );
            $pkSolicAfterNames = array_map(fn($r) => $r->COLUMN_NAME, $pkColsSolicAfter);
            if (!(count($pkSolicAfterNames) === 1 && $pkSolicAfterNames[0] === 'id_solicitud')) {
                DB::statement('ALTER TABLE `solicitud_servicio` ADD PRIMARY KEY (`id_solicitud`)');
            }

            // 4) Modify dependent FK columns that referenced solicitud_servicio.id_solicitud: mensajes, pagos, opiniones_servicio
            $deps = ['mensajes', 'pagos', 'opiniones_servicio'];
            foreach ($deps as $t) {
                // Only modify if table exists and column exists
                if (Schema::hasTable($t) && Schema::hasColumn($t, 'fk_id_solicitud')) {
                    DB::statement("ALTER TABLE `{$t}` MODIFY `fk_id_solicitud` VARCHAR(6) NOT NULL");
                }
            }

            // 5) Recreate foreign keys: solicitud_servicio.fk_id_evento -> evento(id_evento)
            DB::statement('ALTER TABLE `solicitud_servicio` ADD CONSTRAINT `solicitud_servicio_fk_id_evento_foreign` FOREIGN KEY (`fk_id_evento`) REFERENCES `evento`(`id_evento`) ON DELETE CASCADE');

            // Recreate foreign keys for fk_id_solicitud in dependent tables
            if (Schema::hasTable('mensajes') && Schema::hasColumn('mensajes', 'fk_id_solicitud')) {
                DB::statement('ALTER TABLE `mensajes` ADD CONSTRAINT `mensajes_fk_id_solicitud_foreign` FOREIGN KEY (`fk_id_solicitud`) REFERENCES `solicitud_servicio`(`id_solicitud`) ON DELETE CASCADE');
            }
            if (Schema::hasTable('pagos') && Schema::hasColumn('pagos', 'fk_id_solicitud')) {
                DB::statement('ALTER TABLE `pagos` ADD CONSTRAINT `pagos_fk_id_solicitud_foreign` FOREIGN KEY (`fk_id_solicitud`) REFERENCES `solicitud_servicio`(`id_solicitud`)');
            }
            if (Schema::hasTable('opiniones_servicio') && Schema::hasColumn('opiniones_servicio', 'fk_id_solicitud')) {
                DB::statement('ALTER TABLE `opiniones_servicio` ADD CONSTRAINT `opiniones_servicio_fk_id_solicitud_foreign` FOREIGN KEY (`fk_id_solicitud`) REFERENCES `solicitud_servicio`(`id_solicitud`)');
            }

            // commit only if we started the transaction and it's still active
            if ($transactionStarted && $pdo && method_exists($pdo, 'inTransaction') && $pdo->inTransaction()) {
                DB::commit();
            }
            Schema::enableForeignKeyConstraints();
        } catch (\Exception $e) {
            // rollback only if we started the transaction and it's active
            if ($transactionStarted && $pdo && method_exists($pdo, 'inTransaction') && $pdo->inTransaction()) {
                DB::rollBack();
            }
            Schema::enableForeignKeyConstraints();
            // rethrow so migration fails visibly
            throw $e;
        }
    }

    /**
     * Reverse the migrations.
     * Reverting this change is risky and not implemented.
     */
    public function down(): void
    {
        throw new \RuntimeException('This migration is not reversible. Restore from backup to revert.');
    }
};
