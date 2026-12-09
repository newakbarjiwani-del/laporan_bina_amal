# Tagihan Siswa (Yayasan) — Design Spec

**Date:** 2026-11-19  
**Status:** Approved for implementation  
**Scope:** Read-only list of `scctbill` joined to `scctcust`

## Goal

Enable **Keuangan → Tagihan Siswa** so Yayasan can browse student bills with filters and pagination.

## Column mapping (UI → DB)

| UI label | Source | Notes |
|----------|--------|--------|
| No VA SPP | computed | `5012` + `scctcust.CODE01` + `scctcust.NOCUST` |
| ID Keu | `scctbill.CUSTID` | |
| Nama | `scctcust.NMCUST` | left join |
| Kelas | `scctcust.DESC02` | |
| Unit | `scctcust.CODE01` | |
| Nama tagihan | `BILLNM` | |
| Periode | `BILLAC` | YYYYMM |
| Sisa tagihan | `PAYMENTLEFT` | |
| Jumlah terbayar | `BILLPAID` | |
| Tgl pembayaran | `PAIDDT` | |
| Cicilan | `INSTALLMENT` | |
| Urutan bayar | `FUrutan` | |
| No daftar | `scctcust.NUM2ND` | |
| Boleh cicil | `isINSTALLABLE` | display Ya/Tidak (`1`/`0`) |
| Tgl tagih | `FTGLTagihan` | |
| Discount | `DISCAM` | |
| Nominal asli | `BILLAM` | |
| Ket | `CUTAM_REASON` | |
| Bill ID | `BILLCD` | |

Primary key for model: `AA`.

## Filters

| Filter | Field | Behavior |
|--------|-------|----------|
| Periode | `BILLAC` | dropdown distinct |
| ID Keu | `CUSTID` | exact |
| Kelas | `CODE01`\|\|`DESC02` | same key pattern as Data Siswa |
| Nama | `NMCUST` | like |
| Nama tagihan | `BILLNM` | dropdown distinct |
| Tahun angkatan | `BTA` | dropdown distinct |
| Jumlah dibayar | `BILLPAID` | exact |

## Access

- Route group: existing `auth` + `yayasan` middleware
- Yayasan (`admyys`) only

## UI

- Enable menu item Tagihan Siswa in `config/yayasan_menu.php`
- Index: filter bar + wide table + Yayasan pagination (jump to page)
- Compact money formatting; empty → `—`
- No create/edit/delete

## Backend

- Model: `App\Models\Scctbill` (`scctbill`, PK `AA`, no timestamps) + `belongsTo` Scctcust
- Controller: `App\Http\Controllers\Yayasan\TagihanSiswaController@index`
- Route: `GET yayasan/keuangan/tagihan-siswa` → `yayasan.tagihan-siswa.index`
- Expand local/test `scctbill` migration columns as needed

## Tests

- Yayasan can view list with mapped columns / VA
- Non-yayasan forbidden
- Filters (periode, id keu, kelas, nama, nama tagihan, BTA, jumlah dibayar)
- Pagination jump UI present when multi-page

## Out of scope

- Edit / hapus / create tagihan
- Data Tagihan Lunas, pembayaran, transfer VA
