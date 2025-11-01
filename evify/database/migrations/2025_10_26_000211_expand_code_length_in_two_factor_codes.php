<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('two_factor_codes') || ! Schema::hasColumn('two_factor_codes', 'code')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'])) {
            return;
        }

        DB::statement('ALTER TABLE two_factor_codes MODIFY code VARCHAR(255)');
    }

    public function down(): void
    {
        if (! Schema::hasTable('two_factor_codes') || ! Schema::hasColumn('two_factor_codes', 'code')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'])) {
            return;
        }

        DB::statement('ALTER TABLE two_factor_codes MODIFY code VARCHAR(6)');
    }
};
