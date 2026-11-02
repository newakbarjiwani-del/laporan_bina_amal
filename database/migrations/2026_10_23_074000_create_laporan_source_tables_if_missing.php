<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create laporan source tables for local/testing only.
     * Remote production already has these tables.
     */
    public function up(): void
    {
        if (! Schema::hasTable('mst_sekolah')) {
            Schema::create('mst_sekolah', function (Blueprint $table) {
                $table->integer('id')->primary();
                $table->string('CODE01', 3)->nullable();
                $table->string('DESC01', 50)->nullable();
                $table->string('Rek', 50)->nullable();
            });
        }

        if (! Schema::hasTable('mst_kelas')) {
            Schema::create('mst_kelas', function (Blueprint $table) {
                $table->integer('id')->primary();
                $table->string('kelas', 50)->nullable();
                $table->string('jenjang', 30)->nullable();
                $table->string('unit', 30)->nullable();
                $table->string('kelompok', 30)->nullable();
                $table->string('CODE01', 30)->nullable();
            });
        }

        if (! Schema::hasTable('scctcust')) {
            Schema::create('scctcust', function (Blueprint $table) {
                $table->integer('CUSTID')->primary();
                $table->string('NOCUST', 15)->nullable();
                $table->string('NMCUST', 70)->nullable();
                $table->string('CODE01', 10)->nullable();
                $table->string('DESC01', 100)->nullable();
                $table->string('CODE03', 5)->nullable();
                $table->string('DESC03', 100)->nullable();
            });
        }

        if (! Schema::hasTable('scctbill')) {
            Schema::create('scctbill', function (Blueprint $table) {
                $table->integer('AA')->primary();
                $table->string('BTA', 30)->nullable();
                $table->integer('CUSTID')->nullable();
            });
        }

        if (! Schema::hasTable('sccttran')) {
            Schema::create('sccttran', function (Blueprint $table) {
                $table->integer('urut')->primary();
                $table->integer('CUSTID')->nullable();
                $table->string('METODE', 15)->nullable();
                $table->dateTime('TRXDATE')->nullable();
                $table->string('KDCHANNEL', 15)->nullable();
                $table->bigInteger('DEBET')->nullable();
                $table->string('BILLID', 50)->nullable();
                $table->string('BILLTARGET', 50)->nullable();
                $table->string('BILLPERIOD', 10)->nullable();
                $table->string('ISREVERSAL', 5)->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Do not drop remote production tables.
    }
};
