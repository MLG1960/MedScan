<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - MediScan</title>
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body class="login-body">
    <div class="login-card">
        <div class="login-brand">
            <div class="brand-badge">M</div>
            <div>
                <div class="brand-title">MediScan</div>
                <div class="brand-sub">Puskesmas Harapan Baru</div>
            </div>
        </div>
        <h2>Login</h2>

        @if(!empty($error))
            <p class="login-error">{{ $error }}</p>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label>NIP</label>
            <input type="text" name="nip" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
    </div>
<script src="{{ asset('assets/password.js') }}"></script>
</body>
</html>