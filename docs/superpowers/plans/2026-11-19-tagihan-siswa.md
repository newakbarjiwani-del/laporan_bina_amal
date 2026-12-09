# Tagihan Siswa Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Read-only Yayasan list of `scctbill` joined to `scctcust` with filters and pagination.

**Architecture:** Mirror Data Siswa — Eloquent model + single index controller + Blade table in yayasan layout. Left join customer for name/class/VA. Expand test migration columns for `scctbill`.

**Tech Stack:** Laravel 13, Pest, Blade, Tailwind v4, existing Yayasan pagination view.

## File map

- `docs/superpowers/specs/2026-11-19-tagihan-siswa-design.md` — spec
- `app/Models/Scctbill.php` — model
- `app/Http/Controllers/Yayasan/TagihanSiswaController.php` — index
- `resources/views/yayasan/tagihan-siswa/index.blade.php` — UI
- `routes/web.php` — route
- `config/yayasan_menu.php` — enable menu
- `database/migrations/2026_10_23_074000_create_laporan_source_tables_if_missing.php` — full scctbill cols
- `tests/Feature/TagihanSiswaTest.php` — feature tests

### Task 1: Failing tests

Write Pest feature tests for access, mapped columns, filters, pagination.

### Task 2: Model + migration columns

Create `Scctbill`, expand local `scctbill` schema for tests.

### Task 3: Controller + route + menu

Implement filtered query, wire route and menu.

### Task 4: Blade index

Filter bar + table + pagination; reuse Data Siswa visual patterns.

### Task 5: Verify

`php artisan test --compact --filter=TagihanSiswa` + Pint dirty.
