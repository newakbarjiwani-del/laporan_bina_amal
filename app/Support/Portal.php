<?php

namespace App\Support;

use Illuminate\Support\Facades\View;

class Portal
{
    /**
     * @var list<string>
     */
    private const KEYS = ['yayasan', 'admfak', 'kantin', 'kasir', 'bprs'];

    public static function key(): string
    {
        $shared = View::shared('portal');

        if (is_string($shared) && in_array($shared, self::KEYS, true)) {
            return $shared;
        }

        if (request()->routeIs('admfak.*')) {
            return 'admfak';
        }

        if (request()->routeIs('kantin.*')) {
            return 'kantin';
        }

        if (request()->routeIs('kasir.*')) {
            return 'kasir';
        }

        if (request()->routeIs('bprs.*')) {
            return 'bprs';
        }

        return 'yayasan';
    }

    public static function isAdmfak(): bool
    {
        return self::key() === 'admfak';
    }

    public static function isKantin(): bool
    {
        return self::key() === 'kantin';
    }

    public static function isKasir(): bool
    {
        return self::key() === 'kasir';
    }

    public static function isBprs(): bool
    {
        return self::key() === 'bprs';
    }

    public static function menuConfig(): string
    {
        return match (self::key()) {
            'admfak' => 'admfak_menu',
            'kantin' => 'kantin_menu',
            'kasir' => 'kasir_menu',
            'bprs' => 'bprs_menu',
            default => 'yayasan_menu',
        };
    }

    public static function routeName(string $name): string
    {
        $name = ltrim($name, '.');

        foreach (['yayasan.', 'admfak.', 'kantin.', 'kasir.', 'bprs.'] as $prefix) {
            if (str_starts_with($name, $prefix)) {
                $name = substr($name, strlen($prefix));
                break;
            }
        }

        return self::key().'.'.$name;
    }

    public static function route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return route(self::routeName($name), $parameters, $absolute);
    }

    public static function dashboardRoute(): string
    {
        return match (self::key()) {
            'kantin' => 'kantin.tap.index',
            'kasir' => 'kasir.tagihan-siswa.index',
            'bprs' => 'bprs.data-siswa.index',
            default => self::routeName('dashboard'),
        };
    }

    public static function roleLabel(): string
    {
        return match (self::key()) {
            'admfak' => 'Sekolah (admfak)',
            'kantin' => 'Kantin',
            'kasir' => 'Kasir',
            'bprs' => 'BPRS / BMT',
            default => 'Yayasan',
        };
    }

    public static function brandLabel(): string
    {
        return match (self::key()) {
            'admfak' => 'Sekolah',
            'kantin' => 'Kantin',
            'kasir' => 'Kasir',
            'bprs' => 'BPRS',
            default => 'Yayasan',
        };
    }
}
