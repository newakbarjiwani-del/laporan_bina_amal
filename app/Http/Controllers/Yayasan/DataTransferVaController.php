<?php

namespace App\Http\Controllers\Yayasan;

use App\Models\Sccttran;
use App\Support\YayasanLookups;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DataTransferVaController extends DataPembayaranController
{
    protected string $pageTitle = 'Data Transfer VA';

    protected string $pageKicker = 'Keuangan / Data Transfer VA';

    protected string $pageSubtitle = 'Top up VA (NOREFF nomor VA, bukan loket).';

    protected string $sectionTitle = 'Daftar Transfer VA';

    protected string $routeName = 'yayasan.data-transfer-va.index';

    protected string $emptyMessage = 'Belum ada data transfer VA.';

    protected string $amountField = 'KREDIT';

    /**
     * @param  Builder<Sccttran>  $query
     */
    protected function applyTransactionScope(Builder $query): void
    {
        $query->transferVa();
    }

    /**
     * @return Collection<int, string>
     */
    protected function channelOptions(): Collection
    {
        return YayasanLookups::transferVaChannels();
    }

    /**
     * @return Collection<int, string>
     */
    protected function billTargetOptions(): Collection
    {
        return YayasanLookups::transferVaBillTargets();
    }
}
