<?php

namespace App\Http\Controllers\Kantin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kantin\UpdatePasswordRequest;
use App\Models\CyberKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingAkunController extends Controller
{
    public function edit(): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();

        return view('kantin.setting-akun.edit', [
            'account' => $user,
        ]);
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();

        $user->forceFill([
            'password' => $request->validated('password'),
        ])->save();

        return redirect()
            ->route('kantin.setting-akun.edit')
            ->with('status', 'Password berhasil diganti.');
    }
}
