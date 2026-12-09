<?php

return [
    [
        'key' => 'master',
        'label' => 'Master Data',
        'items' => [
            [
                'label' => 'Data Siswa',
                'route' => 'bprs.data-siswa.index',
                'enabled' => true,
                'active' => 'bprs.data-siswa.*',
            ],
        ],
    ],
    [
        'key' => 'keuangan',
        'label' => 'Keuangan',
        'items' => [
            [
                'label' => 'Data Tagihan',
                'route' => 'bprs.tagihan-siswa.index',
                'enabled' => true,
                'active' => 'bprs.tagihan-siswa.*',
            ],
            [
                'label' => 'Manual Pembayaran',
                'route' => 'bprs.manual-pembayaran.index',
                'enabled' => true,
                'active' => 'bprs.manual-pembayaran.*',
            ],
            [
                'label' => 'Data Tagihan Lunas',
                'route' => 'bprs.tagihan-lunas.index',
                'enabled' => true,
                'active' => 'bprs.tagihan-lunas.*',
            ],
            [
                'label' => 'Data Pembayaran',
                'route' => 'bprs.data-pembayaran.index',
                'enabled' => true,
                'active' => 'bprs.data-pembayaran.*',
            ],
            [
                'label' => 'Data Transfer VA',
                'route' => 'bprs.data-transfer-va.index',
                'enabled' => true,
                'active' => 'bprs.data-transfer-va.*',
            ],
            [
                'label' => 'Saldo VA SPP',
                'route' => 'bprs.saldo-va-spp.index',
                'enabled' => true,
                'active' => 'bprs.saldo-va-spp.*',
            ],
            [
                'label' => 'Saldo VA Saku',
                'route' => 'bprs.saldo-va-saku.index',
                'enabled' => true,
                'active' => 'bprs.saldo-va-saku.*',
            ],
        ],
    ],
    [
        'key' => 'cashless',
        'label' => 'Cashless Saku Kartu',
        'items' => [
            [
                'label' => 'Data Transaksi',
                'route' => 'bprs.cashless.transaksi.index',
                'enabled' => true,
                'active' => 'bprs.cashless.transaksi.*',
            ],
            [
                'label' => 'Data Rekap Transaksi',
                'route' => 'bprs.cashless.rekap.index',
                'enabled' => true,
                'active' => 'bprs.cashless.rekap.*',
            ],
            [
                'label' => 'Data Pencairan',
                'route' => 'bprs.cashless.pencairan.index',
                'enabled' => true,
                'active' => 'bprs.cashless.pencairan.*',
            ],
        ],
    ],
];
