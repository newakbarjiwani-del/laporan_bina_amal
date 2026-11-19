# Master Kelas (Yayasan) — Design Spec

**Date:** 2026-11-19  
**Status:** Approved for implementation  
**Scope:** Approach A — list + create, mirror Master Sekolah

## Goal

Enable **Master Data → Master Kelas** so Yayasan can view and add rows from `mst_kelas`.

## Column mapping (UI → DB)

| UI label | DB column | Notes |
|----------|-----------|--------|
| Sekolah | `unit` | Copied from selected `mst_sekolah.DESC01` (truncated to 30) |
| Kelas | `jenjang` | Free text |
| Kelompok | `kelas` | Free text |
| (hidden) | `CODE01` | Copied from selected `mst_sekolah.CODE01` |
| (unused) | `kelompok` | Left null on create |

## Access

- Route group: existing `auth` + `yayasan` middleware
- Yayasan (`admyys`) only

## UI

- Enable menu item Master Kelas in `config/yayasan_menu.php`
- Index: No, Sekolah, Kelas, Kelompok; filter; + Tambah Kelas
- Create: Sekolah dropdown from `mst_sekolah`, Kelas text, Kelompok text
- Success: redirect to index with flash status

## Backend

- Controller: `App\Http\Controllers\Yayasan\MasterKelasController` (`index`, `create`, `store`)
- Form request: `StoreMasterKelasRequest`
- Routes under `yayasan/master/kelas`:
  - `GET /` → index
  - `GET /create` → create
  - `POST /` → store
- New `id` = max(id) + 1 (non-incrementing PK)
- Store input: `CODE01` (must exist on `mst_sekolah`); resolve `unit` from that school

## Validation

| Field | Rules |
|-------|--------|
| `CODE01` | required, exists:mst_sekolah,CODE01 |
| `jenjang` | required, string, max:30 |
| `kelas` | required, string, max:50 |

## Tests

- Yayasan can view list with mapped labels
- Non-yayasan forbidden
- Yayasan can open create form
- Valid store persists unit/jenjang/kelas/CODE01 and leaves kelompok null
- Invalid/missing school rejected

## Out of scope

- Edit / delete
- Editing DB `kelompok` column
- Unit (`admfak`) access
