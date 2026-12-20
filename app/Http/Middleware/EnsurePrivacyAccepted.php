<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePrivacyAccepted
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->privacy_accepted_at === null) {
            return redirect()->route('privacy.show');
        }

        return $next($request);
    }
}
