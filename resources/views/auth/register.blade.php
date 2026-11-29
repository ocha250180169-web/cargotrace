<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Account • CargoTrace</title>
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
            <span class="eyebrow light-text">JOIN THE NETWORK</span>
            <h1>Global Logistics<br>Made Easier</h1>
            <p>Create a customer account to follow your shipments, review delivery estimates, and receive important tracking updates.</p>
        </div>
        <img class="auth-hero-image" src="{{ asset('images/ship-hero.jpg') }}" alt="Cargo ship at sea" loading="lazy">
        <div class="auth-foot">CONNECTED ACROSS BORDERS</div>
    </section>
    <main class="auth-panel">
        <form class="auth-form" method="POST" action="{{ route('register.post') }}">
            @csrf
            <span class="eyebrow">GET STARTED</span>
            <h2>Create your account</h2>
            <p class="muted">Join the CargoTrace global logistics network.</p>
            @if($errors->any())
                <div class="alert error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif
            <label for="name">Full name</label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>
                <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                </button>
            </div>
            <label for="password_confirmation">Confirm password</label>
            <div class="password-field">
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
                <button class="password-toggle" type="button" data-password-toggle aria-controls="password_confirmation" aria-label="Show password" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                </button>
            </div>
            <button class="btn primary full" type="submit">Register</button>
            <div class="auth-switch">Already have an account? <a class="text-link" href="{{ route('login') }}">Login</a></div>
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
