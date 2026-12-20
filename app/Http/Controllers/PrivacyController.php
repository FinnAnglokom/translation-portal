<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrivacyController extends Controller
{
    public function show(): View
    {
        return view('privacy');
    }

    public function accept(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['privacy_accepted_at' => now()])->save();

        return redirect()->route('jobs.index');
    }
}
