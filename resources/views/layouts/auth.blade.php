<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>@yield('title') - {{ __(config('app.name', 'Police Case Management')) }}</title>
    <script>
        (function () {
            var stored = localStorage.getItem('pcms-theme');
            var theme = stored || 'light';
            document.documentElement.dataset.theme = theme;
        })();
    </script>
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body>
    <a href="#main-content" class="skip-link">{{ __('Skip to content') }}</a>

    <div class="auth-theme-toggle">
        @include('partials.language-switcher', ['idSuffix' => 'auth'])
        @include('partials.theme-toggle')
    </div>

    <div class="auth-shell">
        <aside class="auth-aside">
            <div class="auth-aside-brand">
                <img src="{{ asset('assets/adama-police-logo.png') }}"
                     alt="{{ __('Adama / Oromia Police emblem') }}" class="auth-emblem-small">
                <span class="auth-aside-brand-text">
                    <span class="auth-aside-brand-name">{{ __('Police Case Management') }}</span>
                    <span class="auth-aside-brand-sub">{{ __('Adama · Oromia Police') }}</span>
                </span>
            </div>

            <div class="auth-aside-content">
                <div class="auth-emblem-large">
                    <img src="{{ asset('assets/adama-police-logo.png') }}" alt="" aria-hidden="true">
                </div>
                <h1>{{ __('Adama Police Management System') }}</h1>
                <p class="auth-aside-slogan">{{ __('“Service with integrity. Records with accountability.”') }}</p>
            </div>
        </aside>

        <main id="main-content" class="auth-panel">
            <div class="auth-card">
                @include('partials.alerts')
                @yield('content')
            </div>
        </main>
    </div>

    @include('partials.js-translations')
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
