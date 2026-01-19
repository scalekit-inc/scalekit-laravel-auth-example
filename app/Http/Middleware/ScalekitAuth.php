<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware that checks if user is authenticated via Scalekit session.
 * Redirects to login if not authenticated.
 */
class ScalekitAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!session()->has('scalekit_user')) {
            return redirect()->route('auth.login')
                ->with('next', $request->path());
        }

        return $next($request);
    }
}
