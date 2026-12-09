# Export Import Data — Import Siswa (Yayasan) — Design Spec

**Date:** 2026-11-19  
**Status:** Approved for implementation  
**Scope:** Approach 1 — session preview import only (no export of existing students)

## Goal

Enable **Master Data → Export Import Data** so Yayasan can download an Excel template, upload filled rows for a selected school, preview, then confirm insert/update via `web_InputSiswa`.

## Excel template

Row 1 (labels): NIS, NAMA, GENDER, UNIT, KELAS, KELOMPOK, ANGKATAN, ALAMAT, NAMA ORTU, NO WA  
Row 2+: data (dummy contoh Anak Testing). No DB field-name row.

## Preview columns

| Preview | Source |
|---------|--------|
| id keu | NOCUST / NIS |
| nama | NMCUST |
| gender | CODE04 |
| sekolah | selected `mst_sekolah.DESC01` (CODE01 from form) |
| kelas | DESC02 |
| kelompok | DESC03 |
| semester | DESC04 (angkatan) |
| alamat | DESC05 |
| no pendaftaran | `-` (not in Excel) |
| orang tua | GENUS |
| (optional display) NO WA | NO_WA |

## Flow

1. Index: download template + form (sekolah + file)
2. Upload → parse → store rows + CODE01 in session → redirect preview
3. Preview table → Kirim / Batal
4. Kirim: call `web_InputSiswa` per row; flash summary; clear session

## Procedure `web_InputSiswa`

Same logic as `InputSiswa`, plus `NO_WA` on INSERT/UPDATE of `SCCTCUST`.  
`CODE01` always from web-selected school.  
`CODE05` kept for compatibility (empty string if unused).

## Access

- `auth` + `yayasan`
- Enable menu Export Import Data

## Out of scope

- Export existing siswa
- Edit cells in preview
- Async queue
