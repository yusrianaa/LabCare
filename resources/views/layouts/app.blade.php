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
    <header>
        <a href="/">LabCare</a>
        <nav>
            {{-- Tautan halaman ditambahkan bersama anggota lain --}}
        </nav>
    </header>

    <main>
        @yield('content')
    </main>
</body>
</html>