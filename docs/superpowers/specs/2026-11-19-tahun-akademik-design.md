# Tahun Akademik (Yayasan) — Design Spec

**Date:** 2026-11-19  
**Status:** Approved for implementation  
**Scope:** List + create from `mst_thn_aka`, mirror Master Kelas

## Goal

Enable **Master Data → Tahun Akademik** so Yayasan can view and add academic years.

## Column mapping

| UI label | DB column | Notes |
|----------|-----------|--------|
| Tahun Akademik | `thn_aka` | Free text, max 18 |
| (hidden) | `urut` | Auto `max(urut) + 1` |

## Access

- `auth` + `yayasan` middleware
- Yayasan (`admyys`) only

## UI

- Enable menu Tahun Akademik
- Index: No, Tahun Akademik; filter; group by tipe (penuh/ganjil/genap); + Tambah
- Create: one field Tahun Akademik (placeholder e.g. `2027/2028 - GANJIL`)
- Success: redirect index + flash

## Backend

- Model: `App\Models\MstThnAka` (table `mst_thn_aka`, PK `urut`)
- Controller: `MasterTahunAkademikController` index/create/store
- Request: `StoreMasterTahunAkademikRequest`
- Routes: `yayasan/master/tahun-akademik`
- Ensure table exists in source-tables migration for tests

## Validation

| Field | Rules |
|-------|--------|
| `thn_aka` | required, string, max:18, unique:mst_thn_aka,thn_aka |

## Tests

- Yayasan can view list
- Non-yayasan forbidden
- Create form opens
- Valid store persists
- Duplicate thn_aka rejected

## Out of scope

- Edit / delete
- Unit portal access
