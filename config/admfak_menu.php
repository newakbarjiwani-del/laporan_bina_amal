<?php

return [
    [
        'key' => 'laporan',
        'label' => 'Laporan',
        'items' => [
            [
                'label' => 'Periode Pembayaran',
                'route' => 'admfak.laporan.index',
                'enabled' => true,
                'active' => 'admfak.laporan.*',
            ],
        ],
    ],
    [
        'key' => 'master',
        'label' => 'Master Data',
        'items' => [
            [
                'label' => 'Setting Akun',
                'route' => 'admfak.setting-akun.edit',
                'enabled' => true,
                'active' => 'admfak.setting-akun.*',
            ],
            [
                'label' => 'Master Kelas',
                'route' => 'admfak.master.kelas.index',
                'enabled' => true,
                'active' => 'admfak.master.kelas.*',
            ],
            [
                'label' => 'Master Tagihan',
                'route' => 'admfak.master.tagihan.index',
                'enabled' => true,
                'active' => 'admfak.master.tagihan.*',
            ],
            [
                'label' => 'Expor Impor Data',
                'route' => 'admfak.export-import.index',
                'enabled' => true,
                'active' => 'admfak.export-import.*',
            ],
            [
                'label' => 'Data Siswa',
                'route' => 'admfak.data-siswa.index',
                'enabled' => true,
                'active' => 'admfak.data-siswa.*',
            ],
            [
                'label' => 'Pindah Kelas',
                'route' => 'admfak.pindah-kelas.index',
                'enabled' => true,
                'active' => 'admfak.pindah-kelas.*',
            ],
            [
                'label' => 'Update WA Walsan',
                'route' => 'admfak.update-wa-walsan.index',
                'enabled' => true,
                'active' => 'admfak.update-wa-walsan.*',
            ],
        ],
    ],
    [
        'key' => 'keuangan',
        'label' => 'Keuangan',
        'items' => [
            [
                'label' => 'Tagihan Siswa',
                'route' => 'admfak.tagihan-siswa.index',
                'enabled' => true,
                'active' => 'admfak.tagihan-siswa.*',
            ],
            [
                'label' => 'Buat Tagihan Excel',
                'route' => 'admfak.buat-tagihan-excel.index',
                'enabled' => true,
                'active' => 'admfak.buat-tagihan-excel.*',
            ],
            [
                'label' => 'Manual Pembayaran',
                'route' => 'admfak.manual-pembayaran.index',
                'enabled' => true,
                'active' => 'admfak.manual-pembayaran.*',
            ],
            [
                'label' => 'Cek Tagihan & Pembayaran',
                'route' => 'admfak.cek-tagihan-pembayaran.index',
                'enabled' => true,
                'active' => 'admfak.cek-tagihan-pembayaran.*',
            ],
            [
                'label' => 'Data Tagihan Lunas',
                'route' => 'admfak.tagihan-lunas.index',
                'enabled' => true,
                'active' => 'admfak.tagihan-lunas.*',
            ],
            [
                'label' => 'Data Pembayaran',
                'route' => 'admfak.data-pembayaran.index',
                'enabled' => true,
                'active' => 'admfak.data-pembayaran.*',
            ],
            [
                'label' => 'Data Transfer VA',
                'route' => 'admfak.data-transfer-va.index',
                'enabled' => true,
                'active' => 'admfak.data-transfer-va.*',
            ],
            [
                'label' => 'Saldo VA SPP DLL',
                'route' => 'admfak.saldo-va-spp.index',
                'enabled' => true,
                'active' => 'admfak.saldo-va-spp.*',
            ],
            [
                'label' => 'Saldo VA Saku',
                'route' => 'admfak.saldo-va-saku.index',
                'enabled' => true,
                'active' => 'admfak.saldo-va-saku.*',
            ],
        ],
    ],
    [
        'key' => 'cashless',
        'label' => 'Cashless Saku Kartu',
        'items' => [
            [
                'label' => 'Setting Batasan',
                'route' => 'admfak.cashless.setting-batasan.index',
                'enabled' => true,
                'active' => 'admfak.cashless.setting-batasan.*',
            ],
            [
                'label' => 'Setting Kartu',
                'route' => 'admfak.cashless.setting-kartu.index',
                'enabled' => true,
                'active' => 'admfak.cashless.setting-kartu.*',
            ],
            [
                'label' => 'Blokir Kartu',
                'route' => 'admfak.cashless.blokir-kartu.index',
                'enabled' => true,
                'active' => 'admfak.cashless.blokir-kartu.*',
            ],
            [
                'label' => 'Data Transaksi',
                'route' => 'admfak.cashless.transaksi.index',
                'enabled' => true,
                'active' => 'admfak.cashless.transaksi.*',
            ],
        ],
    ],
];
