<?php

namespace App\Http\Controllers\Kantin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return redirect()->route('kantin.tap.index');
    }
}
