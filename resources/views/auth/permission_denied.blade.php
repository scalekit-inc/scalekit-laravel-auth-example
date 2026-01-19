<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scalekit Demo - Permission Denied</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="{{ route('auth.home') }}">Scalekit Demo</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">Welcome, {{ $user['name'] ?? 'User' }}!</span>
                <a class="nav-link" href="{{ route('auth.dashboard') }}">Dashboard</a>
                <form class="d-inline" action="{{ route('auth.logout') }}" method="post">
                    @csrf
                    <button class="btn btn-outline-light btn-sm ms-2" type="submit">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <h2 class="text-warning">🚫 Permission Denied</h2>
                        </div>

                        <div class="alert alert-warning" role="alert">
                            <strong>Access Denied:</strong> You do not have the required permissions to access this page.
                        </div>

                        <p class="text-muted">
                            This page requires specific permissions that are not currently granted to your account.
                            Please contact your administrator if you believe you should have access.
                        </p>

                        <div class="d-grid gap-2">
                            <a href="{{ route('auth.dashboard') }}" class="btn btn-primary">
                                Return to Dashboard
                            </a>
                            <a href="{{ route('auth.home') }}" class="btn btn-outline-secondary">
                                Go to Home
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
