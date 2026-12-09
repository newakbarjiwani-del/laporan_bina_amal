# Data Siswa (Yayasan) — Design Spec

**Date:** 2026-11-19  
**Status:** Approved for implementation  
**Scope:** List + filter + reset password (`scctcust` / `sm_user`)

## Goal

Enable **Master Data → Data Siswa** so Yayasan can browse students from `scctcust`, filter them, and reset login password in `sm_user`.

## Column mapping

| UI | Source |
|----|--------|
| Kode unit | `CODE01` |
| Id keu | `NOCUST` |
| No VA SPP | `5012` + `CODE01` + `NOCUST` |
| No VA Saku | `1876` + `CODE01` + `NOCUST` |
| Nama | `NMCUST` |
| No pendaftaran | `NUM2ND` |
| Status | `STCUST` |
| Jenjang | `CODE02` |
| Kelas | `DESC02` |
| Kelompok | `DESC03` |
| Thn masuk | `DESC04` |
| Nama orang tua | `GENUS` |
| Alamat | `DESC05` |
| No WA | `NO_WA` |
| Gender | `CODE04` |

## Filters

- Tahun angkatan: distinct `DESC04`
- Kelas: combined options `DESC03` + `DESC02` (kelompok + unit kelas)
- Cari: `NMCUST` / `NOCUST`

## Reset password

- Update `sm_user.kunci` where `userlogin` = `NOCUST`
- Default hash: `40bd001563085fc35165329ea1ff5c5ecbdbbeef` (same as import)

## Access

- `auth` + `yayasan`
- Enable menu Data Siswa

## Out of scope

- Create/edit siswa on this page
- Export
