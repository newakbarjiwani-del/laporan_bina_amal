<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\UpdateSettingAkunPasswordRequest;
use App\Models\CyberKey;
use App\Support\Portal;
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
            ->route(Portal::routeName('setting-akun.edit'))
            ->with('status', 'Password berhasil diperbarui.');
    }
}
