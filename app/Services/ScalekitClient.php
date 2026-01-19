<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

/**
 * Scalekit OAuth 2.0 / OIDC client implementation using HTTP API calls.
 *
 * This class handles:
 * - Authorization URL generation
 * - Token exchange
 * - Token refresh
 * - User info retrieval
 * - Token validation
 */
class ScalekitClient
{
    protected $domain;
    protected $clientId;
    protected $clientSecret;
    protected $redirectUri;
    protected $scopes;

    public function __construct()
    {
        $this->domain = config('scalekit.env_url');
        $this->clientId = config('scalekit.client_id');
        $this->clientSecret = config('scalekit.client_secret');
        $this->redirectUri = config('scalekit.redirect_uri');
        $this->scopes = explode(' ', config('scalekit.scopes', 'openid profile email offline_access'));
    }

    /**
     * Generate the authorization URL for OAuth 2.0 login flow.
     *
     * @param string|null $state Optional state parameter for CSRF protection
     * @return string Authorization URL to redirect user to
     */
    public function getAuthorizationUrl($state = null)
    {
        $params = [
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'scope' => implode(' ', $this->scopes),
        ];

        if ($state) {
            $params['state'] = $state;
        }

        return $this->domain . '/oauth/authorize?' . http_build_query($params);
    }

    /**
     * Exchange authorization code for access and refresh tokens.
     *
     * @param string $code Authorization code from OAuth callback
     * @return array Token response containing access_token, refresh_token, expires_in, etc.
     * @throws Exception If token exchange fails
     */
    public function exchangeCodeForTokens($code)
    {
        try {
            $response = Http::asForm()
                ->withBasicAuth($this->clientId, $this->clientSecret)
                ->post($this->domain . '/oauth/token', [
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'redirect_uri' => $this->redirectUri,
                ]);

            if (!$response->successful()) {
                throw new Exception('Token exchange failed: ' . $response->body());
            }

            $tokenResponse = $response->json();

            // Ensure we have expires_in (default to 3600 if not present)
            if (!isset($tokenResponse['expires_in'])) {
                $tokenResponse['expires_in'] = 3600;
            }

            return $tokenResponse;
        } catch (Exception $e) {
            Log::error('Token exchange failed: ' . $e->getMessage());
            throw new Exception('Failed to exchange code for tokens: ' . $e->getMessage());
        }
    }

    /**
     * Refresh an expired access token using the refresh token.
     *
     * @param string $refreshToken The refresh token from previous authentication
     * @return array New token response containing updated access_token, etc.
     * @throws Exception If token refresh fails
     */
    public function refreshAccessToken($refreshToken)
    {
        try {
            $response = Http::asForm()
                ->withBasicAuth($this->clientId, $this->clientSecret)
                ->post($this->domain . '/oauth/token', [
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $refreshToken,
                ]);

            if (!$response->successful()) {
                throw new Exception('Token refresh failed: ' . $response->body());
            }

            $tokenResponse = $response->json();

            // Ensure we have expires_in (default to 3600 if not present)
            if (!isset($tokenResponse['expires_in'])) {
                $tokenResponse['expires_in'] = 3600;
            }

            // Preserve old refresh_token if new one not provided
            if (!isset($tokenResponse['refresh_token']) || !$tokenResponse['refresh_token']) {
                $tokenResponse['refresh_token'] = $refreshToken;
            }

            return $tokenResponse;
        } catch (Exception $e) {
            Log::error('Token refresh failed: ' . $e->getMessage());
            throw new Exception('Failed to refresh access token: ' . $e->getMessage());
        }
    }

    /**
     * Retrieve user information from access token claims.
     *
     * @param string $accessToken Valid OAuth 2.0 access token
     * @return array User information including email, name, roles, permissions, etc.
     * @throws Exception If user info retrieval fails
     */
    public function getUserInfo($accessToken)
    {
        try {
            // Validate token and get claims
            $claims = $this->validateTokenAndGetClaims($accessToken);

            return $claims;
        } catch (Exception $e) {
            Log::error('User info retrieval failed: ' . $e->getMessage());
            throw new Exception('Failed to retrieve user info: ' . $e->getMessage());
        }
    }

    /**
     * Check if a token has expired.
     *
     * @param string $expiresAt DateTime when the token expires
     * @return bool True if token is expired or expires within 5 minutes
     */
    public function isTokenExpired($expiresAt)
    {
        if (!$expiresAt) {
            return true;
        }

        // Consider token expired if it expires within 5 minutes
        $bufferTime = now()->addMinutes(5);
        return $bufferTime >= \Carbon\Carbon::parse($expiresAt);
    }

    /**
     * Get logout URL.
     *
     * @param string|null $accessToken Current access token (not used, but kept for compatibility)
     * @return string Logout URL (caller should redirect user to this URL)
     */
    public function logout($accessToken = null)
    {
        try {
            // Get the base URL from redirect_uri (e.g., http://localhost:8000)
            $baseUrl = parse_url($this->redirectUri, PHP_URL_SCHEME) . '://' .
                       parse_url($this->redirectUri, PHP_URL_HOST) .
                       (parse_url($this->redirectUri, PHP_URL_PORT) ? ':' . parse_url($this->redirectUri, PHP_URL_PORT) : '');

            $params = [
                'post_logout_redirect_uri' => $baseUrl,
            ];

            Log::debug('Logout redirect URI: ' . $baseUrl);

            return $this->domain . '/oidc/logout?' . http_build_query($params);
        } catch (Exception $e) {
            Log::error('Logout URL generation failed: ' . $e->getMessage());
            // Fallback to basic logout URL
            return $this->domain . '/oidc/logout';
        }
    }

    /**
     * Validate access token and get claims including permissions.
     *
     * @param string $accessToken OAuth 2.0 access token to validate
     * @return array Token claims including permissions, roles, etc.
     * @throws Exception If token validation fails
     */
    public function validateTokenAndGetClaims($accessToken)
    {
        try {
            // Decode JWT token without verification (for extracting claims)
            // In production, you should fetch and use the JWKS to verify the token
            $parts = explode('.', $accessToken);
            if (count($parts) !== 3) {
                throw new Exception('Invalid JWT token format');
            }

            // Decode the payload (second part)
            $payload = $parts[1];
            // Add padding if needed
            $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);
            $decoded = base64_decode(strtr($payload, '-_', '+/'));

            $claims = json_decode($decoded, true);

            if (!$claims) {
                throw new Exception('Failed to decode token claims');
            }

            Log::debug('Token validated. Claims keys: ' . implode(', ', array_keys($claims)));

            return $claims;
        } catch (Exception $e) {
            Log::error('Token validation failed: ' . $e->getMessage());
            throw new Exception('Failed to validate token: ' . $e->getMessage());
        }
    }

    /**
     * Check if the access token has a specific permission.
     *
     * @param string $accessToken OAuth 2.0 access token
     * @param string $permission Permission name to check (e.g., 'organization:settings')
     * @return bool True if user has the permission
     */
    public function hasPermission($accessToken, $permission)
    {
        try {
            $claims = $this->validateTokenAndGetClaims($accessToken);

            // Check permissions in various possible claim locations
            $permissions = $claims['permissions'] ??
                          $claims['https://scalekit.com/permissions'] ??
                          $claims['scalekit:permissions'] ??
                          [];

            // Also check in scope if permissions not found
            if (empty($permissions)) {
                $scope = $claims['scope'] ?? '';
                if (is_string($scope)) {
                    $permissions = explode(' ', $scope);
                }
            }

            $hasPermission = in_array($permission, $permissions);
            Log::debug("Permission check: $permission = " . ($hasPermission ? 'true' : 'false') . " (found permissions: " . implode(', ', $permissions) . ")");

            return $hasPermission;
        } catch (Exception $e) {
            Log::error('Error checking permission: ' . $e->getMessage());
            return false;
        }
    }
}
