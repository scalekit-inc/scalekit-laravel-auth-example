# Scalekit Laravel Demo

A Laravel application demonstrating OIDC authentication with Scalekit. This is a Laravel port of the Flask Scalekit example, providing the same functionality using Laravel's elegant syntax and structure.

## Quick Start

```bash
git clone https://github.com/scalekit-inc/scalekit-laravel-auth-example.git
cd scalekit-laravel-auth-example

# 1. Install dependencies
composer install

# 2. Copy environment file
cp .env.example .env

# 3. Configure Scalekit credentials in .env (see Configuration section below)

# 4. Generate application key
php artisan key:generate

# 5. Start the server
php artisan serve
```

The application will be available at [http://localhost:8000](http://localhost:8000)

## Configuration

Update the Scalekit settings in your `.env` file:

```env
SCALEKIT_ENVIRONMENT_URL=https://your-env.scalekit.io
SCALEKIT_CLIENT_ID=YOUR_CLIENT_ID
SCALEKIT_CLIENT_SECRET=YOUR_CLIENT_SECRET
SCALEKIT_REDIRECT_URI=http://localhost:8000/auth/callback
SCALEKIT_SCOPES="openid profile email offline_access"
```

| Variable | Description |
|----------|-------------|
| `SCALEKIT_ENVIRONMENT_URL` | Your Scalekit environment URL (e.g., `https://mycompany.scalekit.io`) |
| `SCALEKIT_CLIENT_ID` | Your Scalekit application's client ID |
| `SCALEKIT_CLIENT_SECRET` | Your Scalekit application's client secret |
| `SCALEKIT_REDIRECT_URI` | Callback URL - must match your Scalekit app configuration |
| `SCALEKIT_SCOPES` | OAuth scopes - keep `offline_access` to enable token refresh |

## How to Use the Application

### Step 1: Visit the Home Page

Navigate to [http://localhost:8000](http://localhost:8000) to see the welcome page.

### Step 2: Sign In

1. Click **"Sign in with Scalekit"** on the home page or navigate to `/login`
2. You'll be redirected to Scalekit's authentication page
3. Complete the authentication with your identity provider (SSO, email, etc.)
4. After successful login, you'll be redirected back to the dashboard

### Step 3: Explore the Dashboard

Once authenticated, you can access:

| Page | URL | Description |
|------|-----|-------------|
| **Dashboard** | `/dashboard` | View your profile, roles, permissions, and token information |
| **Sessions** | `/sessions` | Manage your session, validate tokens, and manually refresh tokens |
| **Organization Settings** | `/organization/settings` | Access protected settings (requires `organization:settings` permission) |

### Step 4: Sign Out

Click **"Logout"** in the navigation to sign out. This will:
- Clear your local session
- Redirect to Scalekit's logout endpoint
- Return you to the home page

## Features

- **OAuth 2.0 / OIDC Authentication**: Enterprise-grade authentication powered by Scalekit
- **Session-Based Authentication**: Secure session management with Laravel's session handling
- **Token Management**: Automatic token refresh for expired access tokens
- **Permission-Based Authorization**: Role and permission-based access control
- **User Profile Dashboard**: Display user information from OIDC claims
- **Session Management**: View and manage active sessions with token validation and refresh
- **Organization Settings**: Protected page demonstrating permission-based access

## Requirements

- PHP >= 8.2
- Composer
- Laravel 12.x
- A Scalekit account and configured application

## Project Structure

### Core Files

- **`app/Services/ScalekitClient.php`**: Scalekit API client service that handles OAuth 2.0 / OIDC operations via HTTP API calls
- **`app/Http/Controllers/AuthController.php`**: Authentication controller with all routes
- **`app/Http/Middleware/`**: Custom middleware for authentication, permissions, and token refresh
  - `ScalekitAuth.php`: Checks if user is authenticated
  - `ScalekitPermission.php`: Checks if user has specific permissions
  - `ScalekitTokenRefresh.php`: Automatically refreshes expired tokens
- **`config/scalekit.php`**: Scalekit configuration file
- **`routes/web.php`**: Application routes

### Views (Blade Templates)

All views are located in `resources/views/auth/`:

- `index.blade.php`: Home page
- `login.blade.php`: Login page
- `dashboard.blade.php`: User dashboard with profile information
- `sessions.blade.php`: Session management page
- `organization_settings.blade.php`: Protected settings page (requires permissions)
- `error.blade.php`: Error page
- `permission_denied.blade.php`: Permission denied page

## Application Routes

### Public Routes

- **`/`** - Home page
- **`/login`** - Login page
- **`/auth/callback`** - OAuth 2.0 callback handler

### Protected Routes (Require Authentication)

- **`/dashboard`** - User dashboard
- **`/logout`** - Logout endpoint
- **`/sessions`** - Session management page
- **`/sessions/validate-token`** - Validate access token (API endpoint)
- **`/sessions/refresh-token`** - Refresh access token (API endpoint)
- **`/organization/settings`** - Organization settings (requires `organization:settings` permission)

## How It Works

### Authentication Flow

1. User clicks "Sign in with Scalekit" on the login page
2. User is redirected to Scalekit's authorization endpoint
3. After successful authentication, Scalekit redirects back to `/auth/callback` with an authorization code
4. The application exchanges the code for access, refresh, and ID tokens
5. User information is extracted from the tokens and stored in the session
6. User is redirected to the dashboard

### Token Refresh

The `ScalekitTokenRefresh` middleware automatically:
- Checks if the access token is expired or about to expire (within 5 minutes)
- Uses the refresh token to obtain a new access token
- Updates the session with the new tokens
- This happens transparently before each request to protected routes

### Permission-Based Authorization

The `ScalekitPermission` middleware:
- Extracts permissions from the access token
- Checks if the required permission exists
- Grants or denies access based on the result
- Example: `/organization/settings` requires the `organization:settings` permission

## Key Differences from Flask Version

While maintaining the same functionality, this Laravel version offers:

1. **Native Laravel Features**: Uses Laravel's routing, middleware, sessions, and Blade templating
2. **HTTP Client**: Uses Laravel's HTTP client instead of the Scalekit Python SDK (since no PHP SDK exists)
3. **Dependency Injection**: Leverages Laravel's service container for ScalekitClient
4. **Middleware Pipeline**: Uses Laravel's middleware stack for authentication and token refresh
5. **Blade Templates**: Uses Blade templating engine with Laravel-specific syntax
6. **Configuration**: Uses Laravel's config system and environment variables
7. **CSRF Protection**: Built-in CSRF protection for all forms

## API Integration

Since Scalekit doesn't have an official PHP SDK, this application makes direct HTTP calls to Scalekit's API endpoints:

- **Authorization**: `GET /oauth/authorize`
- **Token Exchange**: `POST /oauth/token` (grant_type: authorization_code)
- **Token Refresh**: `POST /oauth/token` (grant_type: refresh_token)
- **Logout**: `GET /oidc/logout`

Token validation is performed by decoding the JWT access token (for demo purposes). In production, you should verify the token signature using Scalekit's JWKS endpoint.

## Session Management

The application uses Laravel's session system to store:
- User information (from ID token claims)
- Access token, refresh token, and ID token
- Token expiration time
- User roles and permissions

Sessions are configured in `config/session.php` and use file-based storage by default, making the application immediately runnable without database setup.

## Security Considerations

1. **HTTPS in Production**: Always use HTTPS in production environments
2. **Secret Management**: Never commit `.env` file to version control
3. **Token Security**: Access tokens are stored in server-side sessions, not in client-side cookies
4. **CSRF Protection**: Laravel's CSRF middleware protects all POST requests
5. **Token Verification**: In production, verify JWT signatures using Scalekit's JWKS
6. **Session Encryption**: Enable session encryption in production (`SESSION_ENCRYPT=true`)

## Troubleshooting

### State Mismatch Error

If you encounter a "state mismatch" error:
- Ensure cookies are enabled in your browser
- Check that `SESSION_DRIVER` is set correctly in `.env`
- Clear your browser cookies and try again

### No Refresh Token

If you don't receive a refresh token:
- Ensure `offline_access` is included in `SCALEKIT_SCOPES`
- Check your Scalekit application settings

### Permission Denied

If you cannot access `/organization/settings`:
- Ensure your user has the `organization:settings` permission in Scalekit
- Check the permissions in your access token on the Sessions page

## Development

### Running Tests

```bash
php artisan test
```

### Clearing Cache

```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

### Debugging

Enable debug mode in `.env`:

```env
APP_DEBUG=true
LOG_LEVEL=debug
```

Check logs in `storage/logs/laravel.log` for detailed debugging information.

## License

This is a demonstration application for educational purposes.

## Related Resources

- [Scalekit Documentation](https://docs.scalekit.com/)
- [Laravel Documentation](https://laravel.com/docs)
- [OAuth 2.0 Specification](https://oauth.net/2/)
- [OpenID Connect Specification](https://openid.net/connect/)

## Support

For Scalekit-specific issues, please contact [Scalekit Support](https://scalekit.com/support).

For Laravel-specific issues, refer to the [Laravel Documentation](https://laravel.com/docs).
