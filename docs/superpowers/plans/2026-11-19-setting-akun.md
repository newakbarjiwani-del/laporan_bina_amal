# Setting Akun Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let the logged-in Yayasan (`admyys`) account change its own login password from Master Data → Setting Akun.

**Architecture:** Add `CyberKey::passwordMatches()` shared with login, then a Yayasan `SettingAkunController` with Form Request that verifies current password and updates `cyber_key.password` for `Auth::user()` only. Enable the existing menu stub; Blade form mirrors Master Akun create styling.

**Tech Stack:** Laravel 13, PHP 8.4, Pest, Blade, existing `yayasan` middleware / `CyberKey` auth.

## Global Constraints

- Scope: Yayasan (`admyys`) only — no unit/`admfak` self-service in this plan
- Username is display-only; never accept username change
- Update only the authenticated account’s password
- Password rules: current required + match stored; new min 6 + confirmed
- Password match must support bcrypt/hashed, legacy MD5, and plaintext (same as login)
- If stored password is empty/null, current password check fails
- Follow existing Yayasan Form Request / controller / view patterns
- Use TDD: failing Pest feature tests before implementation
- Run `vendor/bin/pint --dirty --format agent` after PHP changes
- Do not commit unless the user explicitly asks

---

## File map

| File | Role |
|------|------|
| `app/Models/CyberKey.php` | Add `passwordMatches(string $plain): bool` |
| `app/Http/Controllers/Auth/LoginController.php` | Delegate to `CyberKey::passwordMatches()` |
| `app/Http/Controllers/Yayasan/SettingAkunController.php` | `edit` / `update` |
| `app/Http/Requests/Yayasan/UpdateSettingAkunPasswordRequest.php` | Authorize + validate |
| `routes/web.php` | Register GET/PUT setting-akun |
| `config/yayasan_menu.php` | Enable Setting Akun menu item |
| `resources/views/yayasan/setting-akun/edit.blade.php` | Form UI |
| `tests/Feature/SettingAkunTest.php` | Feature coverage |

---

### Task 1: Shared password matching on CyberKey

**Files:**
- Modify: `app/Models/CyberKey.php`
- Modify: `app/Http/Controllers/Auth/LoginController.php`
- Test: `tests/Feature/AuthenticationTest.php` (existing — must still pass)

**Interfaces:**
- Produces: `CyberKey::passwordMatches(string $plain): bool`
- Consumes: raw `password` attribute via `getAttributes()` (not cast accessor)

- [ ] **Step 1: Add `passwordMatches` to CyberKey**

Add this method to `app/Models/CyberKey.php` (after `requiresPassword()`):

```php
public function passwordMatches(string $plain): bool
{
    $stored = $this->getAttributes()['password'] ?? null;

    if (! filled($stored)) {
        return false;
    }

    if (\Illuminate\Support\Facades\Hash::isHashed($stored)) {
        return \Illuminate\Support\Facades\Hash::check($plain, $stored);
    }

    return hash_equals($stored, md5($plain))
        || hash_equals($stored, $plain);
}
```

Prefer a top-of-file `use Illuminate\Support\Facades\Hash;` and call `Hash::` without FQCN.

- [ ] **Step 2: Refactor LoginController to use the model method**

In `app/Http/Controllers/Auth/LoginController.php`, replace the private `passwordMatches` usage with:

```php
if ($password === '' || ! $user->passwordMatches($password)) {
```

Delete the private `passwordMatches` method from `LoginController`.

- [ ] **Step 3: Run existing auth tests**

Run: `php artisan test --compact tests/Feature/AuthenticationTest.php`

Expected: PASS

- [ ] **Step 4: Format dirty PHP**

Run: `vendor/bin/pint --dirty --format agent`

---

### Task 2: Failing Setting Akun feature tests

**Files:**
- Create: `tests/Feature/SettingAkunTest.php`

**Interfaces:**
- Consumes: routes `yayasan.setting-akun.edit`, `yayasan.setting-akun.update` (not implemented yet)
- Produces: red tests that define expected behavior

- [ ] **Step 1: Create the Pest test file**

Run: `php artisan make:test --pest SettingAkunTest --no-interaction`

Replace contents of `tests/Feature/SettingAkunTest.php` with:

```php
<?php

use App\Models\CyberKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function settingAkunYayasan(string $password = 'lama123'): CyberKey
{
    return CyberKey::query()->create([
        'urut' => 16,
        'users' => 'yayasan',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'YAYASAN',
        'kel' => 'admyys',
        'password' => Hash::make($password),
        'unit_id' => null,
    ]);
}

function settingAkunUnit(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => 5,
        'users' => 'admin',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'Super Admin',
        'kel' => 'admin',
        'password' => Hash::make('unit123'),
        'unit_id' => null,
    ]);
}

test('yayasan can view setting akun page with readonly username', function () {
    $user = settingAkunYayasan();

    $this->actingAs($user)
        ->get(route('yayasan.setting-akun.edit'))
        ->assertOk()
        ->assertSee('Setting Akun')
        ->assertSee('yayasan')
        ->assertSee('Password lama')
        ->assertSee('Password baru')
        ->assertSee('Konfirmasi password');
});

test('non yayasan cannot access setting akun', function () {
    $this->actingAs(settingAkunUnit())
        ->get(route('yayasan.setting-akun.edit'))
        ->assertForbidden();
});

test('wrong current password is rejected', function () {
    $user = settingAkunYayasan('lama123');

    $this->actingAs($user)
        ->put(route('yayasan.setting-akun.update'), [
            'current_password' => 'salah',
            'password' => 'baru123',
            'password_confirmation' => 'baru123',
        ])
        ->assertSessionHasErrors('current_password');

    expect($user->fresh()->passwordMatches('lama123'))->toBeTrue();
});

test('mismatched confirmation is rejected', function () {
    $user = settingAkunYayasan('lama123');

    $this->actingAs($user)
        ->put(route('yayasan.setting-akun.update'), [
            'current_password' => 'lama123',
            'password' => 'baru123',
            'password_confirmation' => 'beda123',
        ])
        ->assertSessionHasErrors('password');
});

test('yayasan can update own password and login with new password', function () {
    $user = settingAkunYayasan('lama123');

    $this->actingAs($user)
        ->put(route('yayasan.setting-akun.update'), [
            'current_password' => 'lama123',
            'password' => 'baru123',
            'password_confirmation' => 'baru123',
        ])
        ->assertRedirect(route('yayasan.setting-akun.edit'))
        ->assertSessionHas('status');

    expect($user->fresh()->passwordMatches('baru123'))->toBeTrue();
    expect($user->fresh()->passwordMatches('lama123'))->toBeFalse();

    auth()->logout();

    $this->post(route('login.store'), [
        'username' => 'yayasan',
        'password' => 'baru123',
    ])->assertRedirect(route('yayasan.dashboard'));
});
```

- [ ] **Step 2: Run tests — expect failure**

Run: `php artisan test --compact tests/Feature/SettingAkunTest.php`

Expected: FAIL (route `yayasan.setting-akun.edit` not defined / controller missing)

---

### Task 3: Form request, controller, routes, menu

**Files:**
- Create: `app/Http/Requests/Yayasan/UpdateSettingAkunPasswordRequest.php`
- Create: `app/Http/Controllers/Yayasan/SettingAkunController.php`
- Modify: `routes/web.php`
- Modify: `config/yayasan_menu.php`

**Interfaces:**
- Consumes: `CyberKey::passwordMatches()`, `CyberKey::isYayasan()`
- Produces: `SettingAkunController::edit(): View`, `SettingAkunController::update(UpdateSettingAkunPasswordRequest): RedirectResponse`
- Routes: `yayasan.setting-akun.edit` (GET), `yayasan.setting-akun.update` (PUT)

- [ ] **Step 1: Create Form Request**

```php
<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSettingAkunPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof CyberKey && $user->isYayasan();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = $this->user();

            if (! $user instanceof CyberKey) {
                $validator->errors()->add('current_password', 'Password lama tidak cocok.');

                return;
            }

            $current = (string) $this->input('current_password', '');

            if (! $user->passwordMatches($current)) {
                $validator->errors()->add('current_password', 'Password lama tidak cocok.');
            }
        });
    }
}
```

- [ ] **Step 2: Create controller**

```php
<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\UpdateSettingAkunPasswordRequest;
use App\Models\CyberKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingAkunController extends Controller
{
    public function edit(): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();

        return view('yayasan.setting-akun.edit', [
            'account' => $user,
        ]);
    }

    public function update(UpdateSettingAkunPasswordRequest $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();

        $user->forceFill([
            'password' => $request->validated('password'),
        ])->save();

        return redirect()
            ->route('yayasan.setting-akun.edit')
            ->with('status', 'Password berhasil diperbarui.');
    }
}
```

- [ ] **Step 3: Register routes**

In `routes/web.php`, inside the `yayasan` middleware group (after akun-sekolah routes), add:

```php
use App\Http\Controllers\Yayasan\SettingAkunController;
```

(at the top with other Yayasan imports), then:

```php
Route::get('/setting-akun', [SettingAkunController::class, 'edit'])->name('setting-akun.edit');
Route::put('/setting-akun', [SettingAkunController::class, 'update'])->name('setting-akun.update');
```

- [ ] **Step 4: Enable menu item**

In `config/yayasan_menu.php`, change Setting Akun to:

```php
[
    'label' => 'Setting Akun',
    'route' => 'yayasan.setting-akun.edit',
    'enabled' => true,
    'active' => 'yayasan.setting-akun.*',
],
```

- [ ] **Step 5: Create a minimal Blade stub so GET does not 500**

Create `resources/views/yayasan/setting-akun/edit.blade.php`:

```blade
@extends('layouts.yayasan')

@section('title', 'Setting Akun')
@section('meta_description', 'Ubah password akun login Yayasan Bina Amal.')

@section('yayasan_content')
<header class="mb-5">
    <h2 class="page-title">Setting Akun</h2>
    <p class="page-subtitle">Ubah password akun yang sedang digunakan untuk login.</p>
</header>

<article class="panel max-w-xl p-5">
    @if (session('status'))
        <div class="mb-4 border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('yayasan.setting-akun.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="username" class="form-label">Username</label>
            <input id="username" type="text" value="{{ $account->users }}" readonly class="form-input bg-[#f1f5f9] dark:bg-slate-900">
        </div>

        <div>
            <label for="current_password" class="form-label">Password lama</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="form-input">
        </div>

        <div>
            <label for="password" class="form-label">Password baru</label>
            <input id="password" name="password" type="password" required minlength="6" autocomplete="new-password" class="form-input" placeholder="Minimal 6 karakter">
        </div>

        <div>
            <label for="password_confirmation" class="form-label">Konfirmasi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" autocomplete="new-password" class="form-input">
        </div>

        <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row">
            <a href="{{ route('yayasan.dashboard') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Password</button>
        </div>
    </form>
</article>
@endsection
```

- [ ] **Step 6: Run Setting Akun tests**

Run: `php artisan test --compact tests/Feature/SettingAkunTest.php`

Expected: PASS

- [ ] **Step 7: Run auth regression + pint**

Run: `php artisan test --compact tests/Feature/AuthenticationTest.php`

Run: `vendor/bin/pint --dirty --format agent`

Expected: PASS / pint clean

---

### Task 4: Final verification

**Files:** none new — verify wiring

- [ ] **Step 1: Confirm menu route resolves**

Run: `php artisan route:list --name=yayasan.setting-akun --no-interaction`

Expected: shows `setting-akun.edit` (GET) and `setting-akun.update` (PUT)

- [ ] **Step 2: Run focused suite**

Run: `php artisan test --compact tests/Feature/SettingAkunTest.php tests/Feature/AuthenticationTest.php tests/Feature/YayasanDashboardTest.php`

Expected: all PASS

- [ ] **Step 3: Ask user to run full suite**

Ask user to run: `php artisan test --compact`

---

## Spec coverage checklist

| Spec requirement | Task |
|------------------|------|
| Enable Setting Akun menu | Task 3 |
| Username read-only | Task 3 view |
| Password lama / baru / konfirmasi | Task 3 |
| Yayasan-only access | Task 2–3 |
| Update only Auth::user() | Task 3 controller |
| Shared legacy password match | Task 1 |
| Empty stored password fails current check | Task 1 (`passwordMatches` returns false) + Task 3 validator |
| Feature tests listed in spec | Task 2 |
| Success flash + redirect | Task 3 |

## Out of scope (do not implement)

- Username change
- `admfak` / unit portal self-service
- Email notification after password change
