<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login • CargoTrace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/cargotrace.css') }}">
</head>
<body class="auth-page">
    <section class="auth-visual">
        <a class="brand light" href="{{ route('home') }}" aria-label="CargoTrace home">
            <span class="brand-mark" aria-hidden="true">C</span>
            <span>CargoTrace<small>GLOBAL LOGISTICS</small></span>
        </a>
        <div class="auth-copy">
            <span class="eyebrow light-text">GLOBAL SHIPMENT VISIBILITY</span>
            <h1>Global Logistics<br>Made Easier</h1>
            <p>Follow every shipment across oceans, roads, and borders from one connected workspace.</p>
        </div>
        <img class="auth-hero-image" src="{{ asset('images/ship-hero.jpg') }}" alt="Cargo ship at sea" loading="lazy">
        <div class="auth-foot">BUILT FOR A CONNECTED WORLD</div>
    </section>
    <main class="auth-panel">
        <form class="auth-form" method="POST" action="{{ route('login.post') }}">
            @csrf
            <span class="eyebrow">WELCOME BACK</span>
            <h2>Sign in to CargoTrace</h2>
            <p class="muted">Access your global logistics workspace.</p>
            @if($errors->any())
                <div class="alert error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" autocomplete="email" required autofocus>
            <div class="password-label-row">
                <label for="password">Password</label>
                <a class="auth-help-link" href="#password-help">Forgot password?</a>
            </div>
            <div class="password-field">
                <input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                </button>
            </div>
            <label class="check"><input type="checkbox" name="remember" value="1"> <span>Remember me</span></label>
            <button class="btn primary full" type="submit">Sign in</button>
            <p id="password-help" class="password-help">Password reset is not configured yet. Contact your CargoTrace administrator for assistance.</p>
            <div class="auth-switch">Don’t have an account? <a class="text-link" href="{{ route('register') }}">Register here</a></div>
            <div class="demo-box"><b>Demo accounts</b><br>Admin: admin@cargotrace.test<br>Operator: operator@cargotrace.test<br>Customer: customer@cargotrace.test<br>Shared password: <b>password</b></div>
        </form>
    </main>
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.getAttribute('aria-controls'));
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                button.setAttribute('aria-pressed', String(show));
            });
        });
    </script>
</body>
</html>
