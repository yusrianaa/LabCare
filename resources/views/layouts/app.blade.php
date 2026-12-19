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
    <aside class="topbar app-sidebar">
        <a class="brand" href="/" aria-label="LabCare dashboard">
            <span class="brand-mark">LC</span>
            <span class="brand-text">
                <strong>LabCare</strong>
                <small>Portal Laboratorium</small>
            </span>
        </a>

        <nav class="sidebar-nav" aria-label="Navigasi utama">
            <span class="sidebar-section-label">Menu Utama</span>
            <button class="sidebar-link tab is-active" type="button" data-tab="dashboard" data-nav-roles="admin,petugas_lab,dosen,mahasiswa">
                <span class="sidebar-icon" aria-hidden="true">▦</span>
                <span>Dashboard</span>
            </button>

            <span class="sidebar-section-label" data-nav-section="operational">Operasional</span>
            <button class="sidebar-link tab" type="button" data-tab="laboratories" data-nav-roles="admin,petugas_lab">
                <span class="sidebar-icon" aria-hidden="true">▤</span>
                <span>Laboratorium</span>
            </button>
            <button class="sidebar-link tab" type="button" data-tab="computers" data-nav-roles="admin,petugas_lab">
                <span class="sidebar-icon" aria-hidden="true">▰</span>
                <span>Komputer</span>
            </button>
            <button class="sidebar-link tab" type="button" data-tab="schedules" data-nav-roles="admin,petugas_lab,dosen,mahasiswa">
                <span class="sidebar-icon" aria-hidden="true">◷</span>
                <span>Jadwal Penggunaan</span>
            </button>

            <span class="sidebar-section-label" data-nav-section="transaction">Transaksi</span>
            <button class="sidebar-link tab" type="button" data-tab="reservations" data-nav-roles="admin,petugas_lab,dosen,mahasiswa">
                <span class="sidebar-icon" aria-hidden="true">▧</span>
                <span>Reservasi</span>
            </button>
            <button class="sidebar-link tab" type="button" data-tab="users" data-nav-roles="admin">
                <span class="sidebar-icon" aria-hidden="true">●</span>
                <span>Manajemen Akun</span>
            </button>
            <button class="sidebar-link tab" type="button" data-tab="reports" data-nav-roles="admin,petugas_lab">
                <span class="sidebar-icon" aria-hidden="true">▥</span>
                <span>Laporan</span>
            </button>
            <button id="profile-button" class="sidebar-link" type="button">
                <span class="sidebar-icon" aria-hidden="true">⚙</span>
                <span>Profil &amp; Akun</span>
            </button>
        </nav>

        <div class="sidebar-user">
            <button id="notification-button" class="notification-button" type="button" aria-label="Notifikasi" hidden>
                <span aria-hidden="true">🔔</span>
                <b id="notification-badge" hidden>0</b>
            </button>
            <span id="user-avatar" class="sidebar-avatar" hidden></span>
            <div id="user-summary" class="user-summary" hidden></div>
            <button id="logout-button" class="sidebar-logout" type="button" hidden aria-label="Keluar">
                <span aria-hidden="true">↪</span>
                <span>Keluar</span>
            </button>
        </div>
    </aside>

    <main class="app-shell">
        @yield('content')
    </main>

    <div id="toast" class="toast" role="status" aria-live="polite" hidden></div>
</body>
</html>