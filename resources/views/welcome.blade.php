<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CargoTrace | Global Shipment Visibility</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/cargotrace.css') }}">
</head>
<body class="landing-page">
<header class="landing-nav">
    <a class="brand" href="{{ route('home') }}" aria-label="CargoTrace home">
        <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 36 36" focusable="false">
                <path d="M18 3.5 30 10.4v15.2L18 32.5 6 25.6V10.4L18 3.5Z"/>
                <path d="m18 9 7.8 4.5v9L18 27l-7.8-4.5v-9L18 9Z"/>
                <path d="m18 9 0 9 7.8 4.5M18 18l-7.8 4.5"/>
            </svg>
        </span>
        <span class="brand-name">CargoTrace<small>GLOBAL LOGISTICS</small></span>
    </a>
    <nav class="landing-links" aria-label="Main navigation">
        <a href="{{ route('home') }}">Home</a>
        <a href="{{ route('tracking.index') }}">Tracking</a>
        <a href="#about">About</a>
        <a href="#contact">Contact</a>
        <a class="btn primary" href="{{ route('login') }}">Login</a>
    </nav>
</header>
<main>
    <section class="landing-hero">
        <div class="landing-copy">
            <span class="eyebrow">GLOBAL SHIPMENT VISIBILITY</span>
            <h1>Global Shipment<br>Visibility &amp; Tracking<br><span>Platform</span></h1>
            <p>Track your shipments in real time, follow every route, and stay informed wherever your business takes you.</p>
            <div class="landing-actions">
                <a class="btn primary" href="{{ route('tracking.index') }}">Track Shipment <span aria-hidden="true">→</span></a>
                <a class="btn secondary" href="#about">Learn More</a>
            </div>
        </div>
        <div class="hero-photo-frame" id="global-network">
            <img class="hero-ship-photo" src="{{ asset('images/ship-hero.jpg') }}" alt="Cargo ship carrying containers at sea" fetchpriority="high">
            <span class="hero-photo-overlay" aria-hidden="true"></span>
            <div class="hero-photo-caption">
                <span>CONNECTED GLOBAL LOGISTICS</span>
                <strong>One network. Every shipment.</strong>
                <small>Live visibility from port to destination</small>
            </div>
        </div>
    </section>
    <section class="landing-features" id="about" aria-label="CargoTrace platform features">
        <article class="feature-card">
            <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/></svg></span>
            <div><h2>Real-Time Tracking</h2><p>Get live shipment updates.</p></div>
        </article>
        <article class="feature-card">
            <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/></svg></span>
            <div><h2>Smart Alerts</h2><p>Know when a shipment needs attention.</p></div>
        </article>
        <article class="feature-card">
            <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg></span>
            <div><h2>Global Coverage</h2><p>Follow routes across countries.</p></div>
        </article>
        <article class="feature-card">
            <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.4 8.2-8 10-4.6-1.8-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/></svg></span>
            <div><h2>Reliable &amp; Secure</h2><p>Your shipment data stays protected.</p></div>
        </article>
    </section>
</main>
<footer class="landing-footer" id="contact">
    <div><strong>Need help with a shipment?</strong><span>Sign in to your CargoTrace workspace to access shipment support.</span></div>
    <a href="{{ route('login') }}">Contact your logistics team <span aria-hidden="true">→</span></a>
    <small>© {{ date('Y') }} CargoTrace · Built for a connected world</small>
</footer>
</body>
</html>
