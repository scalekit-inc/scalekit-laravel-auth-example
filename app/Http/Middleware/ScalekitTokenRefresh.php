<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\ScalekitClient;
use Illuminate\Support\Facades\Log;

/**
 * Middleware that automatically refreshes expired Scalekit access tokens.
 *
 * This middleware:
 * 1. Checks if the user has an active Scalekit session
 * 2. Validates if the access token is expired or about to expire
 * 3. Automatically refreshes the token if needed
 * 4. Updates the session with new token information
 */
class ScalekitTokenRefresh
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
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip token refresh for unauthenticated users
        if (!session()->has('scalekit_user')) {
            return $next($request);
        }

        // Skip token refresh for certain paths
        $skipPaths = ['/login', '/auth/callback', '/logout', '/sessions/refresh-token'];
        foreach ($skipPaths as $path) {
            if (str_starts_with($request->path(), ltrim($path, '/'))) {
                return $next($request);
            }
        }

        try {
            // Get token data from session
            $tokenData = session('scalekit_tokens', []);
            if (empty($tokenData)) {
                return $next($request);
            }

            // Check if token is expired or about to expire
            $expiresAt = $tokenData['expires_at'] ?? null;
            if (!$expiresAt) {
                return $next($request);
            }

            // Check if token is expired or expiring soon (within 5 minutes)
            if ($this->scalekitClient->isTokenExpired($expiresAt)) {
                // Token is expired or expiring soon, try to refresh it
                $refreshToken = $tokenData['refresh_token'] ?? null;
                if ($refreshToken) {
                    try {
                        Log::info('Refreshing token automatically');
                        $tokenResponse = $this->scalekitClient->refreshAccessToken($refreshToken);

                        // Update session with new tokens
                        $expiresIn = $tokenResponse['expires_in'] ?? 3600;
                        $newExpiresAt = now()->addSeconds($expiresIn);

                        session([
                            'scalekit_tokens' => [
                                'access_token' => $tokenResponse['access_token'],
                                'refresh_token' => $tokenResponse['refresh_token'] ?? $refreshToken,
                                'id_token' => $tokenResponse['id_token'] ?? $tokenData['id_token'] ?? null,
                                'expires_at' => $newExpiresAt->toIso8601String(),
                                'expires_in' => $expiresIn,
                            ]
                        ]);

                        Log::info('Token refreshed successfully');
                    } catch (\Exception $e) {
                        Log::error('Failed to refresh token: ' . $e->getMessage());
                        // If refresh fails, clear session and require re-authentication
                        // This handles cases where refresh token is expired/revoked
                        if (str_contains($e->getMessage(), 'invalid_grant')) {
                            Log::warning('Refresh token invalid or expired, clearing session');
                            session()->flush();
                        }
                    }
                } else {
                    Log::warning('No refresh token available');
                }
            }
        } catch (\Exception $e) {
            Log::error('Error in token refresh middleware: ' . $e->getMessage());
        }

        return $next($request);
    }
}
