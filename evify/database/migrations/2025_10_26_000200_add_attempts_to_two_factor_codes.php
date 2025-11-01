<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('two_factor_codes', function (Blueprint $table) {
            if (! Schema::hasColumn('two_factor_codes', 'attempts')) {
                $table->unsignedSmallInteger('attempts')->default(0)->after('expires_at');
            }
            if (! Schema::hasColumn('two_factor_codes', 'max_attempts')) {
                $table->unsignedSmallInteger('max_attempts')->default(3)->after('attempts');
            }
        });
    }

    public function down(): void
    {
        Schema::table('two_factor_codes', function (Blueprint $table) {
            if (Schema::hasColumn('two_factor_codes', 'max_attempts')) {
                $table->dropColumn('max_attempts');
            }
            if (Schema::hasColumn('two_factor_codes', 'attempts')) {
                $table->dropColumn('attempts');
            }
        });
    }
};
