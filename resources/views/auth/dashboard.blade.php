@php
$initials = '';
if (!empty($given_name)) {
    $initials = strtoupper(substr($given_name, 0, 1));
    if (!empty($family_name)) {
        $initials .= strtoupper(substr($family_name, 0, 1));
    }
} elseif (!empty($name)) {
    $initials = strtoupper(substr($name, 0, 1));
} else {
    $initials = 'U';
}
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scalekit Demo - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .card { box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); border: none; }
        .profile-avatar { width: 80px; height: 80px; font-size: 2rem; font-weight: bold; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .profile-header { background: linear-gradient(to right, #ffffff, #f8f9fa); }
        dl dt { font-weight: 600; color: #6c757d; }
        dl dd { color: #212529; }
        .badge { font-weight: 500; font-size: 0.875rem; }
    </style>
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
    <main class="container mt-4">
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm profile-header">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-auto">
                                <div class="profile-avatar text-white rounded-circle d-flex align-items-center justify-content-center">{{ $initials }}</div>
                            </div>
                            <div class="col">
                                <h2 class="mb-1">@if($given_name || $family_name){{ $given_name }} {{ $family_name }}@else{{ $name }}@endif</h2>
                                <p class="text-muted mb-2">✉️ {{ $email ?: 'No email available' }}</p>
                                @if($preferred_username)<p class="text-muted mb-0">👤 @{{ $preferred_username }}</p>@endif
                            </div>
                            <div class="col-auto"><span class="badge bg-success px-3 py-2">✓ Authenticated</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-white"><h5 class="mb-0">Profile Details</h5></div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            @if($given_name)<dt class="col-sm-4">Given Name</dt><dd class="col-sm-8">{{ $given_name }}</dd>@endif
                            @if($family_name)<dt class="col-sm-4">Family Name</dt><dd class="col-sm-8">{{ $family_name }}</dd>@endif
                            @if($name && (!$given_name || !$family_name))<dt class="col-sm-4">Full Name</dt><dd class="col-sm-8">{{ $name }}</dd>@endif
                            <dt class="col-sm-4">Email Address</dt><dd class="col-sm-8">{{ $email ?: 'N/A' }}</dd>
                            @if($preferred_username)<dt class="col-sm-4">Username</dt><dd class="col-sm-8">@{{ $preferred_username }}</dd>@endif
                            <dt class="col-sm-4">User ID (Subject)</dt><dd class="col-sm-8"><code class="text-muted">{{ $subject ?: 'N/A' }}</code></dd>
                        </dl>
                    </div>
                </div>
                @if(count($roles) > 0 || count($permissions) > 0)
                <div class="card mt-4">
                    <div class="card-header bg-white"><h5 class="mb-0">Roles & Permissions</h5></div>
                    <div class="card-body">
                        @if(count($roles) > 0)
                        <div class="mb-3"><h6 class="text-muted mb-2">Roles</h6><div>@foreach($roles as $role)<span class="badge bg-secondary me-1 mb-1 px-3 py-2">{{ $role }}</span>@endforeach</div></div>
                        @endif
                        @if(count($permissions) > 0)
                        <div><h6 class="text-muted mb-2">Permissions</h6><div>@foreach($permissions as $permission)<span class="badge bg-info me-1 mb-1 px-3 py-2">{{ $permission }}</span>@endforeach</div></div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header"><h6 class="mb-0">Quick Actions</h6></div>
                    <div class="card-body"><div class="d-grid gap-2"><button class="btn btn-outline-secondary" onclick="window.print()">Print Dashboard</button></div></div>
                </div>
                <div class="card mt-3">
                    <div class="card-header"><h6 class="mb-0">Session Status</h6></div>
                    <div class="card-body">
                        <div class="d-flex align-items-center"><span class="badge bg-success me-2">Active</span><small class="text-muted">Authenticated via Scalekit OIDC</small></div>
                        @if($token_expires_at)<small class="text-muted d-block mt-1">Token expires: {{ $token_expires_at->format('Y-m-d H:i:s') }}</small>@endif
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-header"><h6 class="mb-0">Management</h6></div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="{{ route('auth.sessions') }}" class="btn btn-outline-info btn-sm">Session Management</a>
                            <a href="{{ route('auth.organization_settings') }}" class="btn btn-outline-primary btn-sm">Organization Settings</a>
                            <small class="text-muted mt-2">Requires: organization:settings permission</small>
                        </div>
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-header"><h6 class="mb-0">Token Values</h6></div>
                    <div class="card-body">
                        <button class="btn btn-sm btn-outline-secondary w-100" type="button" data-bs-toggle="collapse" data-bs-target="#tokenValues"><span id="tokenToggleText">Show</span> Tokens</button>
                        <div class="collapse mt-2" id="tokenValues">
                            @if($access_token)<div class="mb-2"><small><strong>Access Token:</strong> <button class="btn btn-xs btn-outline-primary btn-sm float-end" onclick="copyToClipboard('accessToken')">Copy</button></small><div class="p-2 bg-light border rounded" style="word-break: break-all; font-family: monospace; font-size: 0.75em;" id="accessToken">{{ $access_token }}</div></div>@endif
                            @if($id_token)<div class="mb-2"><small><strong>ID Token:</strong> <button class="btn btn-xs btn-outline-primary btn-sm float-end" onclick="copyToClipboard('idToken')">Copy</button></small><div class="p-2 bg-light border rounded" style="word-break: break-all; font-family: monospace; font-size: 0.75em;" id="idToken">{{ $id_token }}</div></div>@endif
                            @if($refresh_token)<div class="mb-2"><small><strong>Refresh Token:</strong> <button class="btn btn-xs btn-outline-primary btn-sm float-end" onclick="copyToClipboard('refreshToken')">Copy</button></small><div class="p-2 bg-light border rounded" style="word-break: break-all; font-family: monospace; font-size: 0.75em;" id="refreshToken">{{ $refresh_token }}</div></div>@endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0">OIDC Claims (Top 10)</h5></div>
                    <div class="card-body">
                        @if(count($claims) > 0)
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>Claim</th><th>Value</th></tr></thead>
                                <tbody>
                                    @foreach(array_slice($claims, 0, 10, true) as $key => $value)
                                    <tr><td><code>{{ $key }}</code></td><td>{{ is_string($value) && strlen($value) > 100 ? substr($value, 0, 100) . '...' : (is_array($value) ? json_encode($value) : $value) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <small class="text-muted">Showing first 10 claims.</small>
                        @else
                        <em class="text-muted">No claims available</em>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyToClipboard(elementId) {
            const element = document.getElementById(elementId);
            const text = element.textContent;
            navigator.clipboard.writeText(text).then(function() {
                const button = event.target;
                const originalText = button.textContent;
                button.textContent = 'Copied!';
                button.classList.remove('btn-outline-primary');
                button.classList.add('btn-success');
                setTimeout(function() {
                    button.textContent = originalText;
                    button.classList.remove('btn-success');
                    button.classList.add('btn-outline-primary');
                }, 2000);
            }).catch(function(err) {
                console.error('Failed to copy: ', err);
                alert('Failed to copy to clipboard');
            });
        }
        const tokenCollapse = document.getElementById('tokenValues');
        if (tokenCollapse) {
            tokenCollapse.addEventListener('show.bs.collapse', function() {
                document.getElementById('tokenToggleText').textContent = 'Hide';
            });
            tokenCollapse.addEventListener('hide.bs.collapse', function() {
                document.getElementById('tokenToggleText').textContent = 'Show';
            });
        }
    </script>
</body>
</html>
