<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scalekit Demo - Organization Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="{{ route('auth.home') }}">Scalekit Demo</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">Welcome, {{ $name }}!</span>
                <a class="nav-link" href="{{ route('auth.dashboard') }}">Dashboard</a>
                <a class="nav-link" href="{{ route('auth.sessions') }}">Sessions</a>
                <form class="d-inline" action="{{ route('auth.logout') }}" method="post">
                    @csrf
                    <button class="btn btn-outline-light btn-sm ms-2" type="submit">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0">🏢 Organization Settings</h3>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-success">
                            <strong>✓ Access Granted!</strong> You have the required permissions to view this page.
                        </div>

                        <h5>Permission Check Details</h5>
                        <p class="text-muted">
                            This page requires the <code>organization:settings</code> permission. You successfully passed the permission check!
                        </p>

                        <dl class="row">
                            <dt class="col-sm-3">User:</dt>
                            <dd class="col-sm-9">{{ $name }} ({{ $email }})</dd>

                            <dt class="col-sm-3">Required Permission:</dt>
                            <dd class="col-sm-9">
                                <code>organization:settings</code>
                                @if($has_organization_settings)
                                    <span class="badge bg-success ms-2">✓ Granted</span>
                                @else
                                    <span class="badge bg-danger ms-2">✗ Denied</span>
                                @endif
                            </dd>

                            <dt class="col-sm-3">Your Permissions:</dt>
                            <dd class="col-sm-9">
                                @if(count($permissions) > 0)
                                    <div>
                                        @foreach($permissions as $permission)
                                            <span class="badge bg-info me-1 mb-1">{{ $permission }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <em class="text-muted">No permissions found</em>
                                @endif
                            </dd>
                        </dl>

                        <hr>

                        <h5>Organization Settings</h5>
                        <p class="text-muted">
                            This is a protected page that demonstrates permission-based access control using Scalekit.
                            In a real application, you would see organization configuration options here.
                        </p>

                        <div class="alert alert-info">
                            <strong>Note:</strong> This is a demo page. Actual organization settings would be implemented here.
                        </div>

                        <div class="d-grid gap-2 d-md-flex mt-4">
                            <a href="{{ route('auth.dashboard') }}" class="btn btn-primary">Return to Dashboard</a>
                            <a href="{{ route('auth.sessions') }}" class="btn btn-outline-secondary">View Sessions</a>
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-body">
                        <h6 class="card-title">How Permission Checking Works</h6>
                        <p class="card-text small">
                            When you accessed this page, the Laravel application:
                        </p>
                        <ol class="small">
                            <li>Checked if you were authenticated</li>
                            <li>Retrieved your access token from the session</li>
                            <li>Validated the token and extracted the claims</li>
                            <li>Checked if the <code>organization:settings</code> permission exists in your token</li>
                            <li>Granted or denied access based on the result</li>
                        </ol>
                        <p class="card-text small text-muted">
                            This ensures that only authorized users can access protected resources.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
