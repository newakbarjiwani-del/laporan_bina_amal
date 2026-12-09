<?php

namespace App\Http\Controllers\Yayasan;

class TagihanLunasController extends TagihanSiswaController
{
    protected string $pageTitle = 'Data Tagihan Lunas';

    protected string $pageKicker = 'Keuangan / Data Tagihan Lunas';

    protected string $pageSubtitle = 'Tagihan siswa yang sudah lunas (PAIDST = 1).';

    protected string $sectionTitle = 'Daftar Tagihan Lunas';

    protected string $routeName = 'yayasan.tagihan-lunas.index';

    protected bool $onlyPaid = true;

    protected bool $showLunasExtras = true;

    protected string $defaultSort = 'tgl_bayar';
}
