# Master Tagihan Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Yayasan can list `mst_tagihan`, inline-update cicil/prioritas, and create new tagihan rows.

**Architecture:** Mirror Master Kelas: Eloquent model + Yayasan controller + form requests + Blade index/create under yayasan middleware. Index resolves sekolah name via `CODE01`; update only touches `isINSTALLMENT` and `Priority`.

**Tech Stack:** Laravel 13, Pest, Blade, Tailwind v4

## Global Constraints

- Yayasan (`admyys`) only via existing `auth` + `yayasan` middleware
- `isINSTALLMENT` stored as string `"1"` / `"0"`
- PK `urut` is non-incrementing; create uses `max(urut)+1`
- Do not edit nama/kode/sekolah after create; no delete

---

### Task 1: Model + migration + failing feature tests

**Files:**
- Create: `app/Models/MstTagihan.php`
- Modify: `database/migrations/2026_10_23_074000_create_laporan_source_tables_if_missing.php`
- Create: `tests/Feature/MasterTagihanTest.php`

- [x] Write failing Pest tests for index/create/store/update/auth
- [x] Add `mst_tagihan` to if-missing migration
- [x] Add `MstTagihan` model
- [x] Run tests — expect fail on missing routes/controller

### Task 2: Backend routes, requests, controller

**Files:**
- Create: `app/Http/Controllers/Yayasan/MasterTagihanController.php`
- Create: `app/Http/Requests/Yayasan/StoreMasterTagihanRequest.php`
- Create: `app/Http/Requests/Yayasan/UpdateMasterTagihanRequest.php`
- Modify: `routes/web.php`
- Modify: `config/yayasan_menu.php`

- [x] Implement controller index/create/store/update
- [x] Wire routes + enable menu
- [x] Run tests — expect pass for HTTP/DB (views may still fail)

### Task 3: Blade views + polish

**Files:**
- Create: `resources/views/yayasan/master/tagihan/index.blade.php`
- Create: `resources/views/yayasan/master/tagihan/create.blade.php`

- [x] Index with inline update forms + sekolah lookup
- [x] Create form
- [x] Run focused Pest suite green
- [x] Run pint on dirty PHP
