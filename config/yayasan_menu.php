<?php

return [
    [
        'key' => 'laporan',
        'label' => 'Laporan',
        'items' => [
            [
                'label' => 'Periode Pembayaran',
                'route' => 'yayasan.laporan.index',
                'enabled' => true,
                'active' => 'yayasan.laporan.*',
            ],
        ],
    ],
    [
        'key' => 'master',
        'label' => 'Master Data',
        'items' => [
            [
                'label' => 'Master Sekolah',
                'route' => 'yayasan.master.sekolah.index',
                'enabled' => true,
                'active' => 'yayasan.master.sekolah.*',
            ],
            [
                'label' => 'Master Akun Sekolah',
                'route' => 'yayasan.master.akun-sekolah.index',
                'enabled' => true,
                'active' => 'yayasan.master.akun-sekolah.*',
            ],
            [
                'label' => 'Setting Akun',
                'route' => 'yayasan.setting-akun.edit',
                'enabled' => true,
                'active' => 'yayasan.setting-akun.*',
            ],
            [
                'label' => 'Master Kelas',
                'route' => 'yayasan.master.kelas.index',
                'enabled' => true,
                'active' => 'yayasan.master.kelas.*',
            ],
            [
                'label' => 'Tahun Akademik',
                'route' => 'yayasan.master.tahun-akademik.index',
                'enabled' => true,
                'active' => 'yayasan.master.tahun-akademik.*',
            ],
            [
                'label' => 'Master Tagihan',
                'route' => 'yayasan.master.tagihan.index',
                'enabled' => true,
                'active' => 'yayasan.master.tagihan.*',
            ],
            [
                'label' => 'Export Import Data',
                'route' => 'yayasan.export-import.index',
                'enabled' => true,
                'active' => 'yayasan.export-import.*',
            ],
            [
                'label' => 'Data Siswa',
                'route' => 'yayasan.data-siswa.index',
                'enabled' => true,
                'active' => 'yayasan.data-siswa.*',
            ],
            [
                'label' => 'Pindah Kelas',
                'route' => 'yayasan.pindah-kelas.index',
                'enabled' => true,
                'active' => 'yayasan.pindah-kelas.*',
            ],
            [
                'label' => 'Update WA Walsan',
                'route' => 'yayasan.update-wa-walsan.index',
                'enabled' => true,
                'active' => 'yayasan.update-wa-walsan.*',
            ],
        ],
    ],
    [
        'key' => 'keuangan',
        'label' => 'Keuangan',
        'items' => [
            [
                'label' => 'Tagihan Siswa',
                'route' => 'yayasan.tagihan-siswa.index',
                'enabled' => true,
                'active' => 'yayasan.tagihan-siswa.*',
            ],
            [
                'label' => 'Manual Pembayaran',
                'route' => 'yayasan.manual-pembayaran.index',
                'enabled' => true,
                'active' => 'yayasan.manual-pembayaran.*',
            ],
            [
                'label' => 'Cek Tagihan & Pembayaran',
                'route' => 'yayasan.cek-tagihan-pembayaran.index',
                'enabled' => true,
                'active' => 'yayasan.cek-tagihan-pembayaran.*',
            ],
            [
                'label' => 'Data Tagihan Lunas',
                'route' => 'yayasan.tagihan-lunas.index',
                'enabled' => true,
                'active' => 'yayasan.tagihan-lunas.*',
            ],
            [
                'label' => 'Data Pembayaran',
                'route' => 'yayasan.data-pembayaran.index',
                'enabled' => true,
                'active' => 'yayasan.data-pembayaran.*',
            ],
            [
                'label' => 'Data Transfer VA',
                'route' => 'yayasan.data-transfer-va.index',
                'enabled' => true,
                'active' => 'yayasan.data-transfer-va.*',
            ],
            [
                'label' => 'Saldo VA SPP DLL',
                'route' => 'yayasan.saldo-va-spp.index',
                'enabled' => true,
                'active' => 'yayasan.saldo-va-spp.*',
            ],
            [
                'label' => 'Saldo VA Saku',
                'route' => 'yayasan.saldo-va-saku.index',
                'enabled' => true,
                'active' => 'yayasan.saldo-va-saku.*',
            ],
            [
                'label' => 'Hapus Tagihan',
                'route' => null,
                'enabled' => false,
            ],
        ],
    ],
    [
        'key' => 'cashless',
        'label' => 'Cashless Saku Kartu',
        'items' => [
            [
                'label' => 'Setting Batasan',
                'route' => 'yayasan.cashless.setting-batasan.index',
                'enabled' => true,
                'active' => 'yayasan.cashless.setting-batasan.*',
            ],
            [
                'label' => 'Setting Kartu',
                'route' => 'yayasan.cashless.setting-kartu.index',
                'enabled' => true,
                'active' => 'yayasan.cashless.setting-kartu.*',
            ],
            [
                'label' => 'Blokir Kartu',
                'route' => 'yayasan.cashless.blokir-kartu.index',
                'enabled' => true,
                'active' => 'yayasan.cashless.blokir-kartu.*',
            ],
            [
                'label' => 'Kelola ID Kantin',
                'route' => 'yayasan.cashless.kelola-kantin.index',
                'enabled' => true,
                'active' => 'yayasan.cashless.kelola-kantin.*',
            ],
            [
                'label' => 'Data Transaksi',
                'route' => 'yayasan.cashless.transaksi.index',
                'enabled' => true,
                'active' => 'yayasan.cashless.transaksi.*',
            ],
            [
                'label' => 'Data Rekap Transaksi',
                'route' => 'yayasan.cashless.rekap.index',
                'enabled' => true,
                'active' => 'yayasan.cashless.rekap.*',
            ],
        ],
    ],
];
