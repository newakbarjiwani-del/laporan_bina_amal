# Master Tagihan (Yayasan) — Design Spec

**Date:** 2026-11-19  
**Status:** Approved for implementation  
**Scope:** Approach C — list + inline update cicil/prioritas + create

## Goal

Enable **Master Data → Master Tagihan** so Yayasan can view `mst_tagihan`, toggle installment status, change priority order, and add new billing types.

## Column mapping (UI → DB)

| UI label | DB column | Notes |
|----------|-----------|--------|s
| Nama tagihan | `tagihan` | Free text, max 30 |
| Status cicil | `isINSTALLMENT` | Stored as string `"1"` (Cicil) or `"0"` (Non-cicil) |
| Prioritas | `Priority` | Integer order |
| Sekolah | `CODE01` | Resolved to `mst_sekolah.DESC01` for display |
| Kode | `kode` | Create only (char 5) |
| (hidden) | `urut` | PK, auto `max(urut) + 1` on create |

## Access

- Route group: existing `auth` + `yayasan` middleware
- Yayasan (`admyys`) only

## UI

- Enable menu item Master Tagihan in `config/yayasan_menu.php`
- Index columns: No, Nama tagihan, Sekolah, Status cicil, Prioritas
- Index actions per row: select Cicil/Non-cicil, number input Prioritas, button Simpan (PATCH/PUT that row)
- Filter + optional group by Sekolah
- Button: + Tambah Tagihan
- Create form: Sekolah dropdown (`mst_sekolah`), Nama tagihan, Kode, Status cicil, Prioritas
- Success: redirect to index with flash status

## Backend

- Model: `App\Models\MstTagihan` (`mst_tagihan`, PK `urut`, non-incrementing, no timestamps)
- Controller: `App\Http\Controllers\Yayasan\MasterTagihanController`
  - `index`, `create`, `store`, `update`
- Form requests:
  - `StoreMasterTagihanRequest`
  - `UpdateMasterTagihanRequest` (only `isINSTALLMENT`, `Priority`)
- Routes under `yayasan/master/tagihan`:
  - `GET /` → index
  - `GET /create` → create
  - `POST /` → store
  - `PUT|PATCH /{tagihan}` → update (`{tagihan}` = `urut`)
- Ensure `mst_tagihan` exists in source-tables migration for tests
- Index joins/looks up sekolah name by `CODE01`

## Validation

### Store

| Field | Rules |
|-------|--------|
| `CODE01` | required, exists:mst_sekolah,CODE01 |
| `tagihan` | required, string, max:30 |
| `kode` | required, string, size:5 |
| `isINSTALLMENT` | required, in:0,1 |
| `Priority` | required, integer, min:0 |

### Update

| Field | Rules |
|-------|--------|
| `isINSTALLMENT` | required, in:0,1 |
| `Priority` | required, integer, min:0 |

## Tests

- Yayasan can view list (nama, sekolah, cicil status, prioritas)
- Non-yayasan forbidden
- Yayasan can open create form
- Valid store persists all fields with next `urut`
- Invalid/missing school rejected
- Yayasan can update `isINSTALLMENT` and `Priority` for a row
- Update rejects invalid installment/priority values

## Out of scope

- Delete
- Edit nama / kode / sekolah after create
- Unit (`admfak`) access
