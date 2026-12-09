<?php

return [
    [
        'key' => 'keuangan',
        'label' => 'Keuangan',
        'items' => [
            [
                'label' => 'Data Tagihan',
                'route' => 'kasir.tagihan-siswa.index',
                'enabled' => true,
                'active' => 'kasir.tagihan-siswa.*',
            ],
            [
                'label' => 'Manual Pembayaran',
                'route' => 'kasir.manual-pembayaran.index',
                'enabled' => true,
                'active' => 'kasir.manual-pembayaran.*',
            ],
            [
                'label' => 'Data Tagihan Lunas',
                'route' => 'kasir.tagihan-lunas.index',
                'enabled' => true,
                'active' => 'kasir.tagihan-lunas.*',
            ],
            [
                'label' => 'Data Pembayaran',
                'route' => 'kasir.data-pembayaran.index',
                'enabled' => true,
                'active' => 'kasir.data-pembayaran.*',
            ],
        ],
    ],
];
