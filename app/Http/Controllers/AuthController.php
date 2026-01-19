<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ScalekitClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Controller for Scalekit authentication and authorization.
 * Handles login, callback, logout, dashboard, sessions, and organization settings.
 */
class AuthController extends Controller
{
    protected $scalekitClient;

    public function __construct(ScalekitClient $scalekitClient)
    {
        $this->scalekitClient = $scalekitClient;
    }

    /**
     * Home page with login option.
     * Route: /
     */
    public function home()
    {
        // If user is already authenticated, redirect to dashboard
        if (session()->has('scalekit_user')) {
            return redirect()->route('auth.dashboard');
        }

        return view('auth.index');
    }

    /**
     * Custom login page.
     * Route: /login
     */
    public function login()
    {
        // If user is already authenticated, redirect to dashboard
        if (session()->has('scalekit_user')) {
            return redirect()->route('auth.dashboard');
        }

        // Generate state parameter for CSRF protection
        $state = Str::random(32);
        session(['oauth_state' => $state]);

        // Get authorization URL from Scalekit
        $authUrl = $this->scalekitClient->getAuthorizationUrl($state);

        Log::debug('Generated OAuth state: ' . substr($state, 0, 10) . '... (stored in session)');

        return view('auth.login', ['auth_url' => $authUrl]);
    }

    /**
     * Handle OAuth 2.0 callback from Scalekit.
     * Route: /auth/callback
     */
    public function callback(Request $request)
    {
        // Verify state parameter
        $state = $request->query('state');
        $storedState = session('oauth_state');

        Log::debug('Callback received state: ' . ($state ? substr($state, 0, 10) : 'None') . '...');
        Log::debug('Stored state in session: ' . ($storedState ? substr($storedState, 0, 10) : 'None') . '...');

        if (!$state || $state !== $storedState) {
            Log::error("OAuth state mismatch - received: $state, stored: $storedState");
            $errorDetails = "State mismatch. Received state: " . ($state ? substr($state, 0, 20) : 'None') .
                          ", Stored state: " . ($storedState ? substr($storedState, 0, 20) : 'None');
            return response()->view('auth.error', [
                'error' => "Invalid state parameter. $errorDetails. Please try logging in again. Make sure cookies are enabled."
            ], 400);
        }

        // Clear state from session
        session()->forget('oauth_state');

        // Get authorization code
        $code = $request->query('code');
        $error = $request->query('error');

        if ($error) {
            Log::error("OAuth error: $error");
            return response()->view('auth.error', [
                'error' => "Authentication failed: $error"
            ], 400);
        }

        if (!$code) {
            return response()->view('auth.error', [
                'error' => 'No authorization code received.'
            ], 400);
        }

        try {
            // Exchange code for tokens
            $tokenResponse = $this->scalekitClient->exchangeCodeForTokens($code);

            $accessToken = $tokenResponse['access_token'] ?? null;
            $refreshToken = $tokenResponse['refresh_token'] ?? null;
            $idToken = $tokenResponse['id_token'] ?? null;
            $expiresIn = $tokenResponse['expires_in'] ?? 3600;

            // Log token response for debugging
            Log::debug('Token response keys: ' . implode(', ', array_keys($tokenResponse)));
            Log::debug('Has refresh_token: ' . ($refreshToken ? 'true' : 'false'));

            // Decode ID token to get user profile information (primary source)
            $idTokenClaims = [];
            if ($idToken) {
                try {
                    // ID tokens are JWTs with format: header.payload.signature
                    $parts = explode('.', $idToken);
                    if (count($parts) === 3) {
                        // Decode the payload (second part)
                        // Add padding if needed
                        $payload = $parts[1];
                        $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);
                        $decoded = base64_decode(strtr($payload, '-_', '+/'));
                        $idTokenClaims = json_decode($decoded, true);
                        Log::debug('ID token claims: ' . implode(', ', array_keys($idTokenClaims)));
                        Log::debug('ID token user info: sub=' . ($idTokenClaims['sub'] ?? '') .
                                 ', email=' . ($idTokenClaims['email'] ?? '') .
                                 ', name=' . ($idTokenClaims['name'] ?? ''));
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to decode ID token: ' . $e->getMessage());
                }
            }

            // Get user information from access token (for roles/permissions)
            $userInfo = [];
            try {
                $userInfo = $this->scalekitClient->getUserInfo($accessToken);
                Log::debug('Access token claims received: ' . implode(', ', array_keys($userInfo)));
            } catch (\Exception $e) {
                Log::warning('Could not get user info from access token: ' . $e->getMessage());
            }

            // Merge claims - ID token claims take precedence for user profile info
            // Start with access token (for roles/permissions), then overlay ID token claims
            $mergedClaims = array_merge($userInfo, $idTokenClaims);

            // Log what we're using for user profile
            Log::debug('Using merged claims - name: ' . ($mergedClaims['name'] ?? '') .
                     ', email: ' . ($mergedClaims['email'] ?? ''));

            // Store user and token information in session
            $expiresAt = now()->addSeconds($expiresIn);
            session([
                'scalekit_user' => [
                    'sub' => $mergedClaims['sub'] ?? null,
                    'email' => $mergedClaims['email'] ?? null,
                    'name' => $mergedClaims['name'] ?? null,
                    'given_name' => $mergedClaims['given_name'] ?? null,
                    'family_name' => $mergedClaims['family_name'] ?? null,
                    'preferred_username' => $mergedClaims['preferred_username'] ?? null,
                    'claims' => $mergedClaims,
                ],
                'scalekit_tokens' => [
                    'access_token' => $accessToken,
                    'refresh_token' => $refreshToken,
                    'id_token' => $idToken,
                    'expires_at' => $expiresAt->toIso8601String(),
                    'expires_in' => $expiresIn,
                ],
            ]);

            // Extract roles and permissions from user info
            $roles = $userInfo['roles'] ?? $userInfo['https://scalekit.com/roles'] ?? [];
            $permissions = $userInfo['permissions'] ?? $userInfo['https://scalekit.com/permissions'] ?? [];
            session([
                'scalekit_roles' => $roles,
                'scalekit_permissions' => $permissions,
            ]);

            Log::info('User ' . ($mergedClaims['email'] ?? 'unknown') . ' authenticated successfully via Scalekit');

            // Redirect to dashboard
            return redirect()->route('auth.dashboard');
        } catch (\Exception $e) {
            Log::error('Authentication error: ' . $e->getMessage());
            return response()->view('auth.error', [
                'error' => 'Authentication failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Protected dashboard page.
     * Route: /dashboard
     */
    public function dashboard()
    {
        $userData = session('scalekit_user', []);
        $tokenData = session('scalekit_tokens', []);
        $roles = session('scalekit_roles', []);
        $permissions = session('scalekit_permissions', []);

        // Parse expires_at
        $expiresAt = null;
        if (!empty($tokenData['expires_at'])) {
            try {
                $expiresAt = \Carbon\Carbon::parse($tokenData['expires_at']);
            } catch (\Exception $e) {
                // Ignore parse errors
            }
        }

        return view('auth.dashboard', [
            'user' => $userData,
            'name' => $userData['name'] ?? 'User',
            'given_name' => $userData['given_name'] ?? '',
            'family_name' => $userData['family_name'] ?? '',
            'email' => $userData['email'] ?? '',
            'preferred_username' => $userData['preferred_username'] ?? '',
            'subject' => $userData['sub'] ?? '',
            'claims' => $userData['claims'] ?? [],
            'roles' => $roles,
            'permissions' => $permissions,
            'token_expires_at' => $expiresAt,
            'has_access_token' => !empty($tokenData['access_token']),
            'has_refresh_token' => !empty($tokenData['refresh_token']),
            'has_id_token' => !empty($tokenData['id_token']),
            'access_token' => $tokenData['access_token'] ?? '',
            'refresh_token' => $tokenData['refresh_token'] ?? '',
            'id_token' => $tokenData['id_token'] ?? '',
        ]);
    }

    /**
     * Logout the user from both Laravel and Scalekit.
     * Route: /logout
     */
    public function logout()
    {
        $tokenData = session('scalekit_tokens', []);
        $accessToken = $tokenData['access_token'] ?? null;

        // Get logout URL from Scalekit
        if ($accessToken) {
            try {
                $logoutUrl = $this->scalekitClient->logout($accessToken);
                // Clear all session data
                session()->flush();
                // Redirect to Scalekit logout URL instead of just clearing session
                // This ensures proper logout on Scalekit side
                return redirect($logoutUrl);
            } catch (\Exception $e) {
                Log::error('Error during Scalekit logout: ' . $e->getMessage());
            }
        }

        // Clear all session data
        session()->flush();

        Log::info('User logged out');

        return redirect()->route('auth.home');
    }

    /**
     * Display current session information.
     * Route: /sessions
     */
    public function sessions()
    {
        $userData = session('scalekit_user', []);
        $tokenData = session('scalekit_tokens', []);

        // Calculate token expiry info
        $expiresAt = null;
        $minutesUntilExpiry = null;
        $isExpired = false;
        $isExpiringSoon = false;

        if (!empty($tokenData['expires_at'])) {
            try {
                $expiresAt = \Carbon\Carbon::parse($tokenData['expires_at']);
                $now = now();
                $minutesUntilExpiry = (int) $now->diffInMinutes($expiresAt, false);
                $isExpired = $minutesUntilExpiry < 0;
                $isExpiringSoon = $minutesUntilExpiry >= 0 && $minutesUntilExpiry <= 5;
            } catch (\Exception $e) {
                Log::error('Error parsing expires_at: ' . $e->getMessage());
            }
        }

        return view('auth.sessions', [
            'user' => $userData,
            'name' => $userData['name'] ?? 'User',
            'given_name' => $userData['given_name'] ?? '',
            'family_name' => $userData['family_name'] ?? '',
            'email' => $userData['email'] ?? '',
            'preferred_username' => $userData['preferred_username'] ?? '',
            'subject' => $userData['sub'] ?? '',
            'session_info' => [
                'userId' => $userData['sub'] ?? null,
                'email' => $userData['email'] ?? null,
                'name' => $userData['name'] ?? null,
                'given_name' => $userData['given_name'] ?? null,
                'family_name' => $userData['family_name'] ?? null,
                'hasAccessToken' => !empty($tokenData['access_token']),
                'hasRefreshToken' => !empty($tokenData['refresh_token']),
            ],
            'expiry_info' => [
                'expiresAt' => $expiresAt,
                'minutesUntilExpiry' => $minutesUntilExpiry,
                'isExpired' => $isExpired,
                'isExpiringSoon' => $isExpiringSoon,
            ],
            'is_token_expired' => $isExpired,
            'is_token_expiring_soon' => $isExpiringSoon,
            'access_token' => $tokenData['access_token'] ?? '',
            'refresh_token' => $tokenData['refresh_token'] ?? '',
            'id_token' => $tokenData['id_token'] ?? '',
        ]);
    }

    /**
     * Validate the current access token (API endpoint).
     * Route: /sessions/validate-token (POST)
     */
    public function validateToken()
    {
        $tokenData = session('scalekit_tokens', []);
        $accessToken = $tokenData['access_token'] ?? null;

        if (!$accessToken) {
            return response()->json([
                'valid' => false,
                'error' => 'No access token found'
            ]);
        }

        try {
            $userInfo = $this->scalekitClient->getUserInfo($accessToken);

            return response()->json([
                'valid' => true,
                'claims' => $userInfo,
                'message' => 'Token is valid',
                'userId' => $userInfo['sub'] ?? null,
                'email' => $userInfo['email'] ?? null,
                'name' => $userInfo['name'] ?? null,
                'given_name' => $userInfo['given_name'] ?? null,
                'family_name' => $userInfo['family_name'] ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error('Token validation error: ' . $e->getMessage());
            return response()->json([
                'valid' => false,
                'error' => 'Token validation failed: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Refresh the access token (API endpoint).
     * Route: /sessions/refresh-token (POST)
     */
    public function refreshToken()
    {
        $tokenData = session('scalekit_tokens', []);
        $refreshToken = $tokenData['refresh_token'] ?? null;

        Log::debug('Token data keys in session: ' . ($tokenData ? implode(', ', array_keys($tokenData)) : 'No token data'));
        Log::debug('Refresh token present: ' . ($refreshToken ? 'true' : 'false'));

        if (!$refreshToken) {
            return response()->json([
                'success' => false,
                'error' => 'No refresh token available. Make sure you requested the "offline_access" scope during authentication.'
            ]);
        }

        try {
            $tokenResponse = $this->scalekitClient->refreshAccessToken($refreshToken);

            // Update session with new tokens
            $expiresIn = $tokenResponse['expires_in'] ?? 3600;
            $expiresAt = now()->addSeconds($expiresIn);

            session([
                'scalekit_tokens' => [
                    'access_token' => $tokenResponse['access_token'],
                    'refresh_token' => $tokenResponse['refresh_token'] ?? $refreshToken,
                    'id_token' => $tokenResponse['id_token'] ?? $tokenData['id_token'] ?? null,
                    'expires_at' => $expiresAt->toIso8601String(),
                    'expires_in' => $expiresIn,
                ]
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Tokens refreshed successfully',
                'newAccessToken' => $tokenResponse['access_token'],
                'newRefreshToken' => $tokenResponse['refresh_token'] ?? null,
                'newIdToken' => $tokenResponse['id_token'] ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error('Token refresh error: ' . $e->getMessage());
            // If invalid_grant, clear the session to force re-authentication
            if (str_contains($e->getMessage(), 'invalid_grant')) {
                Log::warning('Refresh token invalid or expired, clearing session');
                session()->flush();
                return response()->json([
                    'success' => false,
                    'error' => 'Refresh token expired or invalid. Please log in again.',
                    'requiresReauth' => true
                ], 401);
            }
            return response()->json([
                'success' => false,
                'error' => 'Token refresh failed: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Protected organization settings page.
     * Requires 'organization:settings' permission in the access token.
     * Route: /organization/settings
     */
    public function organizationSettings()
    {
        $userData = session('scalekit_user', []);
        $tokenData = session('scalekit_tokens', []);

        // Get access token to validate and show permissions
        $accessToken = $tokenData['access_token'] ?? null;

        // Get token claims to show permissions
        $claims = [];
        $permissions = [];
        if ($accessToken) {
            try {
                $claims = $this->scalekitClient->validateTokenAndGetClaims($accessToken);
                $permissions = $claims['permissions'] ??
                              $claims['https://scalekit.com/permissions'] ??
                              $claims['scalekit:permissions'] ??
                              [];
            } catch (\Exception $e) {
                Log::error('Error getting token claims: ' . $e->getMessage());
            }
        }

        return view('auth.organization_settings', [
            'user' => $userData,
            'name' => $userData['name'] ?? 'User',
            'email' => $userData['email'] ?? '',
            'permissions' => $permissions,
            'has_organization_settings' => in_array('organization:settings', $permissions),
        ]);
    }
}
