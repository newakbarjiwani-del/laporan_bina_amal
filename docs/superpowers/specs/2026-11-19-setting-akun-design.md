# Setting Akun (Yayasan) — Design Spec

**Date:** 2026-11-19  
**Status:** Approved for implementation  
**Scope:** Approach A — Yayasan (`admyys`) only

## Goal

Allow the logged-in Yayasan account to change its own login password from **Master Data → Setting Akun**.

## Access

- Route group: existing `auth` + `yayasan` middleware
- Only the authenticated `CyberKey` (kel `admyys`) can open and submit the form
- Updates only the password of the currently logged-in account (never another user)

## UI

- Enable menu item `Setting Akun` in `config/yayasan_menu.php`
- Page layout: same Yayasan shell as Master Sekolah / Master Akun Sekolah
- Form fields:
  1. **Username** — display only (current `users`), not submitted as editable value
  2. **Password lama** — required
  3. **Password baru** — required, min 6 characters
  4. **Konfirmasi password** — required, must match password baru
- On success: redirect back to Setting Akun with flash status message

## Backend

- Controller: `App\Http\Controllers\Yayasan\SettingAkunController`
  - `edit()` — show form
  - `update()` — validate and update password
- Form request: `App\Http\Requests\Yayasan\UpdateSettingAkunPasswordRequest`
- Routes (under `yayasan` prefix):
  - `GET  /yayasan/setting-akun` → `yayasan.setting-akun.edit`
  - `PUT  /yayasan/setting-akun` → `yayasan.setting-akun.update`
- Persistence: update `cyber_key.password` for `Auth::user()` via Eloquent (`hashed` cast already on model)
- Current password check: reuse the same matching rules as login (bcrypt/hashed, legacy MD5, plaintext) so older passwords still verify
- If account currently has no password set, password lama validation fails with a clear error (user must set via admin reset flow or treat empty as invalid current password)

## Validation rules

| Field | Rules |
|-------|--------|
| `current_password` | required, string; must match stored password |
| `password` | required, string, min:6, confirmed |
| `password_confirmation` | required (via `confirmed`) |

## Tests (Pest feature)

- Yayasan user can view Setting Akun
- Non-yayasan user is forbidden
- Wrong current password is rejected
- Mismatched confirmation is rejected
- Valid payload updates password and allows login with the new password

## Out of scope

- Changing username
- Portal unit / `admfak` self-service password change
- Email/notification after password change
