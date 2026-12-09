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

        if (! Schema::hasTable('mst_thn_aka')) {
            Schema::create('mst_thn_aka', function (Blueprint $table) {
                $table->integer('urut')->primary();
                $table->string('thn_aka', 18)->nullable();
            });
        }

        if (! Schema::hasTable('mst_tagihan')) {
            Schema::create('mst_tagihan', function (Blueprint $table) {
                $table->integer('urut')->primary();
                $table->string('tagihan', 30)->nullable();
                $table->char('kode', 5)->nullable();
                $table->string('isINSTALLMENT')->nullable();
                $table->string('CODE01', 5)->nullable();
                $table->integer('Priority')->nullable();
            });
        }

        if (! Schema::hasTable('scctcust')) {
            Schema::create('scctcust', function (Blueprint $table) {
                $table->increments('CUSTID');
                $table->string('NOCUST', 15)->nullable();
                $table->string('NMCUST', 70)->nullable();
                $table->string('NUM2ND', 20)->nullable();
                $table->string('STCUST', 1)->nullable();
                $table->string('CODE01', 10)->nullable();
                $table->string('DESC01', 100)->nullable();
                $table->string('CODE02', 50)->nullable();
                $table->string('DESC02', 100)->nullable();
                $table->string('CODE03', 5)->nullable();
                $table->string('DESC03', 100)->nullable();
                $table->string('CODE04', 5)->nullable();
                $table->string('DESC04', 50)->nullable();
                $table->string('CODE05', 5)->nullable();
                $table->string('DESC05', 250)->nullable();
                $table->string('GENUS', 50)->nullable();
                $table->string('NO_WA', 32)->nullable();
                $table->dateTime('LastUpdate')->nullable();
            });
        }

        if (! Schema::hasTable('sm_user')) {
            Schema::create('sm_user', function (Blueprint $table) {
                $table->string('userlogin', 30)->primary();
                $table->string('kunci', 64)->nullable();
                $table->string('ket', 50)->nullable();
                $table->string('CODE01', 10)->nullable();
            });
        }

        if (! Schema::hasTable('scctbill')) {
            Schema::create('scctbill', function (Blueprint $table) {
                $table->integer('AA')->primary();
                $table->integer('CUSTID')->nullable();
                $table->string('BILLCD', 15)->nullable();
                $table->string('BILLAC', 10)->nullable();
                $table->string('BILLNM', 50)->nullable();
                $table->bigInteger('BILLPAID')->nullable();
                $table->bigInteger('BILLAM')->nullable();
                $table->bigInteger('PAYMENTLEFT')->nullable();
                $table->string('FLPART', 1)->nullable();
                $table->string('INSTALLMENT', 10)->nullable();
                $table->string('isINSTALLABLE', 5)->nullable();
                $table->string('PAIDST', 1)->nullable();
                $table->dateTime('PAIDDT')->nullable();
                $table->string('NOREFF', 20)->nullable();
                $table->tinyInteger('FSTSBolehBayar')->nullable();
                $table->integer('FUrutan')->nullable();
                $table->dateTime('FTGLTagihan')->nullable();
                $table->string('FIDBANK', 12)->nullable();
                $table->string('FRecID', 15)->nullable();
                $table->string('BTA', 30)->nullable();
                $table->string('TRANSNO', 255)->nullable();
                $table->dateTime('PAIDDT_ACTUAL')->nullable();
                $table->bigInteger('CUTAM')->nullable();
                $table->string('CUTAM_REASON', 100)->nullable();
                $table->bigInteger('DISCAM')->nullable();
            });
        }

        if (! Schema::hasTable('sccttran')) {
            Schema::create('sccttran', function (Blueprint $table) {
                $table->integer('urut')->primary();
                $table->integer('CUSTID')->nullable();
                $table->string('METODE', 15)->nullable();
                $table->dateTime('TRXDATE')->nullable();
                $table->string('NOREFF', 20)->nullable();
                $table->string('FIDBANK', 10)->nullable();
                $table->string('KDCHANNEL', 15)->nullable();
                $table->bigInteger('DEBET')->nullable();
                $table->bigInteger('KREDIT')->nullable();
                $table->string('REFFBANK', 14)->nullable();
                $table->string('TRANSNO', 50)->nullable();
                $table->string('BILLID', 50)->nullable();
                $table->string('BILLTARGET', 50)->nullable();
                $table->string('INSTALLMENT', 10)->nullable();
                $table->string('ISREVERSAL', 5)->nullable();
                $table->string('BILLPERIOD', 10)->nullable();
                $table->string('HELPDESK', 50)->nullable();
            });
        }

        if (! Schema::hasTable('sccttran_cashless')) {
            Schema::create('sccttran_cashless', function (Blueprint $table) {
                $table->integer('urut')->primary();
                $table->integer('CUSTID')->nullable();
                $table->string('METODE', 15)->nullable();
                $table->dateTime('TRXDATE');
                $table->string('NOREFF', 20)->nullable();
                $table->string('FIDBANK', 10)->nullable();
                $table->string('KDCHANNEL', 15)->nullable();
                $table->bigInteger('DEBET')->default(0);
                $table->bigInteger('KREDIT')->default(0);
                $table->string('REFFBANK', 14)->nullable();
                $table->string('TRANSNO', 20)->nullable();
                $table->string('MERCHANT')->nullable();
                $table->string('KET')->nullable();
            });
        }

        if (! Schema::hasTable('sm_batasan')) {
            Schema::create('sm_batasan', function (Blueprint $table) {
                $table->integer('urut')->primary();
                $table->string('periode', 6)->nullable();
                $table->integer('batas_belanja_hari')->nullable();
                $table->integer('batas_cash')->nullable();
                $table->string('aktif', 1)->nullable();
                $table->string('kelompok_kantin', 2)->nullable();
                $table->string('CODE01', 10)->nullable();
            });
        }

        if (! Schema::hasTable('sm_pin')) {
            Schema::create('sm_pin', function (Blueprint $table) {
                $table->bigInteger('urut')->primary();
                $table->integer('CUSTID')->nullable();
                $table->string('PID', 16)->nullable();
                $table->string('PIN', 6)->nullable();
                $table->string('BLOKIR', 1)->nullable();
                $table->string('CODE01', 5);
            });
        }

        if (! Schema::hasTable('sm_mercan_cair')) {
            Schema::create('sm_mercan_cair', function (Blueprint $table) {
                $table->integer('urut')->primary();
                $table->string('KDMERCAN', 3)->nullable();
                $table->string('NamaPenerima', 30)->nullable();
                $table->dateTime('TglTerima')->nullable();
                $table->bigInteger('Nominal')->nullable();
                $table->char('NoTerima', 16)->nullable();
                $table->date('dari_tgl_tran')->nullable();
                $table->date('akhir_tgl_tran')->nullable();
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
