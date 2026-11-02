<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Remote DB already has cyber_key; this migration adds password when missing
     * and creates the table for local/testing environments.
     */
    public function up(): void
    {
        if (! Schema::hasTable('cyber_key')) {
            Schema::create('cyber_key', function (Blueprint $table) {
                $table->integer('urut')->primary();
                $table->string('users', 10)->nullable();
                $table->string('kunci', 30)->nullable();
                $table->string('fid', 3)->nullable();
                $table->string('ket', 50)->nullable();
                $table->string('kel', 30)->nullable();
                $table->string('password', 255)->nullable();
                $table->string('unit_id', 100)->nullable();
            });

            return;
        }

        if (! Schema::hasColumn('cyber_key', 'password')) {
            Schema::table('cyber_key', function (Blueprint $table) {
                $table->string('password', 255)->nullable();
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

        if (Schema::hasColumn('cyber_key', 'password')) {
            Schema::table('cyber_key', function (Blueprint $table) {
                $table->dropColumn('password');
            });
        }
    }
};
