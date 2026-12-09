<?php

namespace App\Http\Controllers\Bprs;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return redirect()->route('bprs.data-siswa.index');
    }
}
