<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scalekit Demo - Sessions</title>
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
                        <h3 class="mb-0">Session Management</h3>
                    </div>
                    <div class="card-body">
                        <h5>Current Session Information</h5>
                        <dl class="row">
                            <dt class="col-sm-3">User ID:</dt>
                            <dd class="col-sm-9"><code>{{ $session_info['userId'] ?? 'N/A' }}</code></dd>

                            <dt class="col-sm-3">Email:</dt>
                            <dd class="col-sm-9">{{ $session_info['email'] ?? 'N/A' }}</dd>

                            <dt class="col-sm-3">Name:</dt>
                            <dd class="col-sm-9">{{ $session_info['name'] ?? 'N/A' }}</dd>

                            <dt class="col-sm-3">Access Token:</dt>
                            <dd class="col-sm-9">
                                @if($session_info['hasAccessToken'])
                                    <span class="badge bg-success">Present</span>
                                @else
                                    <span class="badge bg-danger">Missing</span>
                                @endif
                            </dd>

                            <dt class="col-sm-3">Refresh Token:</dt>
                            <dd class="col-sm-9">
                                @if($session_info['hasRefreshToken'])
                                    <span class="badge bg-success">Present</span>
                                @else
                                    <span class="badge bg-warning">Missing</span>
                                @endif
                            </dd>
                        </dl>

                        <hr>

                        <h5>Token Expiry Information</h5>
                        <dl class="row">
                            <dt class="col-sm-3">Expires At:</dt>
                            <dd class="col-sm-9">
                                @if($expiry_info['expiresAt'])
                                    {{ $expiry_info['expiresAt']->format('Y-m-d H:i:s') }}
                                @else
                                    N/A
                                @endif
                            </dd>

                            <dt class="col-sm-3">Minutes Until Expiry:</dt>
                            <dd class="col-sm-9">
                                @if($expiry_info['minutesUntilExpiry'] !== null)
                                    @if($expiry_info['isExpired'])
                                        <span class="badge bg-danger">Expired</span>
                                    @elseif($expiry_info['isExpiringSoon'])
                                        <span class="badge bg-warning">{{ $expiry_info['minutesUntilExpiry'] }} minutes (Expiring Soon)</span>
                                    @else
                                        <span class="badge bg-success">{{ $expiry_info['minutesUntilExpiry'] }} minutes</span>
                                    @endif
                                @else
                                    N/A
                                @endif
                            </dd>

                            <dt class="col-sm-3">Status:</dt>
                            <dd class="col-sm-9">
                                @if($is_token_expired)
                                    <span class="badge bg-danger">Token Expired</span>
                                @elseif($is_token_expiring_soon)
                                    <span class="badge bg-warning">Token Expiring Soon</span>
                                @else
                                    <span class="badge bg-success">Token Valid</span>
                                @endif
                            </dd>
                        </dl>

                        <hr>

                        <h5>Session Actions</h5>
                        <div class="d-grid gap-2 d-md-flex">
                            <button class="btn btn-primary" onclick="validateToken()">Validate Token</button>
                            <button class="btn btn-warning" onclick="refreshToken()">Refresh Token</button>
                        </div>

                        <div id="actionResult" class="mt-3"></div>

                        <hr>

                        <h5>Token Details</h5>
                        <div class="accordion" id="tokenAccordion">
                            @if($access_token)
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="headingAccessToken">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAccessToken">
                                        Access Token
                                    </button>
                                </h2>
                                <div id="collapseAccessToken" class="accordion-collapse collapse" data-bs-parent="#tokenAccordion">
                                    <div class="accordion-body">
                                        <div class="p-2 bg-light border rounded" style="word-break: break-all; font-family: monospace; font-size: 0.75em;">{{ $access_token }}</div>
                                        <button class="btn btn-sm btn-outline-primary mt-2" onclick="copyToClipboard('{{ $access_token }}')">Copy</button>
                                    </div>
                                </div>
                            </div>
                            @endif

                            @if($refresh_token)
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="headingRefreshToken">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRefreshToken">
                                        Refresh Token
                                    </button>
                                </h2>
                                <div id="collapseRefreshToken" class="accordion-collapse collapse" data-bs-parent="#tokenAccordion">
                                    <div class="accordion-body">
                                        <div class="p-2 bg-light border rounded" style="word-break: break-all; font-family: monospace; font-size: 0.75em;">{{ $refresh_token }}</div>
                                        <button class="btn btn-sm btn-outline-primary mt-2" onclick="copyToClipboard('{{ $refresh_token }}')">Copy</button>
                                    </div>
                                </div>
                            </div>
                            @endif

                            @if($id_token)
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="headingIdToken">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseIdToken">
                                        ID Token
                                    </button>
                                </h2>
                                <div id="collapseIdToken" class="accordion-collapse collapse" data-bs-parent="#tokenAccordion">
                                    <div class="accordion-body">
                                        <div class="p-2 bg-light border rounded" style="word-break: break-all; font-family: monospace; font-size: 0.75em;">{{ $id_token }}</div>
                                        <button class="btn btn-sm btn-outline-primary mt-2" onclick="copyToClipboard('{{ $id_token }}')">Copy</button>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function validateToken() {
            const resultDiv = document.getElementById('actionResult');
            resultDiv.innerHTML = '<div class="alert alert-info">Validating token...</div>';

            fetch('{{ route("auth.validate_token") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.valid) {
                    resultDiv.innerHTML = `<div class="alert alert-success">✓ Token is valid!<br>User: ${data.email}</div>`;
                } else {
                    resultDiv.innerHTML = `<div class="alert alert-danger">✗ Token is invalid: ${data.error}</div>`;
                }
            })
            .catch(error => {
                resultDiv.innerHTML = `<div class="alert alert-danger">Error: ${error}</div>`;
            });
        }

        function refreshToken() {
            const resultDiv = document.getElementById('actionResult');
            resultDiv.innerHTML = '<div class="alert alert-info">Refreshing token...</div>';

            fetch('{{ route("auth.refresh_token") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    resultDiv.innerHTML = '<div class="alert alert-success">✓ Token refreshed successfully! Reloading page...</div>';
                    setTimeout(() => location.reload(), 1500);
                } else {
                    if (data.requiresReauth) {
                        resultDiv.innerHTML = `<div class="alert alert-warning">${data.error}<br>Redirecting to login...</div>`;
                        setTimeout(() => window.location.href = '{{ route("auth.login") }}', 2000);
                    } else {
                        resultDiv.innerHTML = `<div class="alert alert-danger">✗ Failed to refresh: ${data.error}</div>`;
                    }
                }
            })
            .catch(error => {
                resultDiv.innerHTML = `<div class="alert alert-danger">Error: ${error}</div>`;
            });
        }

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                alert('Copied to clipboard!');
            }).catch(function(err) {
                console.error('Failed to copy: ', err);
                alert('Failed to copy to clipboard');
            });
        }
    </script>
</body>
</html>
