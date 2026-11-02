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
        if (! Schema::hasTable('cyber_key')) {
            return;
        }

        if (! Schema::hasColumn('cyber_key', 'unit_id')) {
            Schema::table('cyber_key', function (Blueprint $table) {
                $table->string('unit_id', 100)->nullable()->after('password');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('cyber_key')) {
            return;
        }

        if (Schema::hasColumn('cyber_key', 'unit_id')) {
            Schema::table('cyber_key', function (Blueprint $table) {
                $table->dropColumn('unit_id');
            });
        }
    }
};
