# Import Siswa (Export Import Data) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Yayasan can download Excel template, upload siswa rows for a school, preview, then confirm via `web_InputSiswa` logic.

**Architecture:** Session-based preview. PHP service mirrors MySQL `web_InputSiswa` (SQLite tests cannot CALL procedures). Minimal XLSX via ZipArchive (no new Composer deps). MySQL migration creates the real procedure for production parity.

**Tech Stack:** Laravel 13, Pest, Blade, ZipArchive XLSX helper

## Global Constraints

- Yayasan only; import only (no export existing)
- `CODE01` from school picker; id keu preview = NOCUST/NIS; no pendaftaran = `-`
- `NO_WA` written to `scctcust.NO_WA`
- Do not add Composer packages without approval

---

### Task 1: Schema + procedure + failing tests

- Expand `scctcust` / add `sm_user` in if-missing migration for tests
- MySQL-only migration creating `web_InputSiswa`
- Feature tests for template, upload preview, confirm, auth

### Task 2: XLSX helper + import service + controller/routes/views

- `App\Support\SimpleXlsx` read/write
- `App\Services\WebInputSiswa` (mirror procedure)
- Controller: index, template, upload, preview, confirm, cancel
- Enable menu; Blade index + preview
