<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\ScalekitClient;

/**
 * Middleware that checks if user has a specific permission in their access token.
 */
class ScalekitPermission
{
    protected $scalekitClient;

    public function __construct(ScalekitClient $scalekitClient)
    {
        $this->scalekitClient = $scalekitClient;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $permission Required permission name (e.g., 'organization:settings')
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        // First check if user is authenticated
        if (!session()->has('scalekit_user')) {
            return redirect()->route('auth.login')
                ->with('next', $request->path());
        }

        // Get access token from session
        $tokenData = session('scalekit_tokens', []);
        $accessToken = $tokenData['access_token'] ?? null;

        if (!$accessToken) {
            abort(403, 'No access token found. Please log in again.');
        }

        // Check permission using Scalekit Client
        if (!$this->scalekitClient->hasPermission($accessToken, $permission)) {
            return response()->view('auth.permission_denied', [
                'user' => session('scalekit_user', [])
            ], 403);
        }

        return $next($request);
    }
}
