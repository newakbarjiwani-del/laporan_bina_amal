<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexIfMissing('scctcust', 'scctcust_stcust_code01_nocust_index', ['STCUST', 'CODE01', 'NOCUST']);
        $this->addIndexIfMissing('scctcust', 'scctcust_stcust_code01_nmcust_index', ['STCUST', 'CODE01', 'NMCUST']);
        $this->addIndexIfMissing('sccttran', 'sccttran_custid_index', ['CUSTID']);
        $this->addIndexIfMissing('sccttran_cashless', 'sccttran_cashless_custid_index', ['CUSTID']);
    }

    public function down(): void
    {
        $this->dropIndexIfExists('scctcust', 'scctcust_stcust_code01_nocust_index');
        $this->dropIndexIfExists('scctcust', 'scctcust_stcust_code01_nmcust_index');
        $this->dropIndexIfExists('sccttran', 'sccttran_custid_index');
        $this->dropIndexIfExists('sccttran_cashless', 'sccttran_cashless_custid_index');
    }

    /**
     * @param  list<string>  $columns
     */
    private function addIndexIfMissing(string $table, string $name, array $columns): void
    {
        if (! Schema::hasTable($table) || $this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($name, $columns): void {
            $blueprint->index($columns, $name);
        });
    }

    private function dropIndexIfExists(string $table, string $name): void
    {
        if (! Schema::hasTable($table) || ! $this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($name): void {
            $blueprint->dropIndex($name);
        });
    }

    private function indexExists(string $table, string $name): bool
    {
        return collect(Schema::getIndexes($table))->contains(
            fn (array $index): bool => ($index['name'] ?? '') === $name,
        );
    }
};
