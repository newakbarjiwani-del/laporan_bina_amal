<?php

return [
    [
        'key' => 'kantin',
        'label' => 'Kantin',
        'items' => [
            [
                'label' => 'TAP Belanja',
                'route' => 'kantin.tap.index',
                'enabled' => true,
                'active' => 'kantin.tap.*',
            ],
            [
                'label' => 'Setting Akun',
                'route' => 'kantin.setting-akun.edit',
                'enabled' => true,
                'active' => 'kantin.setting-akun.*',
            ],
            [
                'label' => 'Data Transaksi',
                'route' => 'kantin.transaksi.index',
                'enabled' => true,
                'active' => 'kantin.transaksi.*',
            ],
        ],
    ],
];
