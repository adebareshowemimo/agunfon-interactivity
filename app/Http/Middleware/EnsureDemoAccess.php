<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDemoAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if ((int) $request->session()->get('demo_access_expires_at', 0) > time()) {
            return $next($request);
        }

        $request->session()->forget('demo_access_expires_at');

        // Only an actual course page becomes the post-login destination. Asset
        // requests must not replace it when a browser loads several URLs at once.
        if ($request->isMethod('GET') && ! str_contains(basename($request->path()), '.')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('demo.index');
    }
}
