<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'LabCare')</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body>
    <header class="topbar">
        <a class="brand" href="/" aria-label="LabCare dashboard">
            <span class="brand-mark">LC</span>
            <span>LabCare</span>
        </a>
        <div class="topbar-actions">
            <div id="user-summary" class="user-summary" hidden></div>
            <button id="logout-button" class="button button-ghost" type="button" hidden>Keluar</button>
        </div>
    </header>

    <main class="app-shell">
        @yield('content')
    </main>

    <div id="toast" class="toast" role="status" aria-live="polite" hidden></div>
</body>
</html>