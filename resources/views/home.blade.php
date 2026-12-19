@extends('layouts.app')

@section('title', 'Dashboard - LabCare')

@section('content')
    <section id="login-view" class="login-view" hidden>
        <div class="login-card">
            <div>
                <span class="eyebrow">LabCare</span>
                <h1>Masuk ke dashboard</h1>
                <p>Gunakan akun uji sesuai peran untuk mengakses aplikasi.</p>
            </div>

            <form id="login-form" class="form-stack">
                <label>
                    Email
                    <input id="login-email" name="email" type="email" value="mahasiswa@labcare.test" required autocomplete="email">
                </label>
                <label>
                    Kata sandi
                    <input id="login-password" name="password" type="password" value="password123" required autocomplete="current-password">
                </label>
                <p id="login-error" class="form-error" hidden></p>
                <button id="login-button" class="button button-primary" type="submit">Masuk</button>
                <button id="forgot-password-button" class="button button-link" type="button">Lupa password?</button>
            </form>
        </div>
    </section>

    <dialog id="forgot-password-dialog" class="dialog">
        <div class="dialog-heading">
            <h2>Lupa password</h2>
            <button class="icon-button" type="button" data-close-dialog="forgot-password-dialog" aria-label="Tutup">&times;</button>
        </div>
        <form id="forgot-password-form" class="form-stack" style="padding:20px;">
            <p>Masukkan email akun Anda. Sistem akan mengirim tautan reset password.</p>
            <label>
                Email
                <input id="forgot-password-email" type="email" required>
            </label>
            <p id="forgot-password-message" class="form-error" hidden></p>
            <button id="forgot-password-submit" class="button button-primary" type="submit">Kirim tautan reset</button>
        </form>
    </dialog>

    <section id="app-view" hidden>
        <div class="workspace-header">
            <div class="workspace-heading">
                <span class="breadcrumb">LabCare <b>/</b> <span id="breadcrumb-current">Dashboard</span></span>
                <h1 id="page-title">Dashboard Laboratorium</h1>
                <p id="page-description">Ringkasan operasional laboratorium dan penggunaan perangkat.</p>
            </div>
            <button id="refresh-button" class="button button-secondary refresh-button" type="button">
                <span aria-hidden="true">↻</span>
                Segarkan data
            </button>
        </div>

        <div id="dashboard-panel" class="tab-panel">
            <div id="dashboard-loading" class="stats-grid" aria-label="Memuat dashboard">
                <div class="stat-card skeleton"></div>
                <div class="stat-card skeleton"></div>
                <div class="stat-card skeleton"></div>
                <div class="stat-card skeleton"></div>
            </div>

            <div id="dashboard-error" class="empty-state" hidden></div>

            <div id="dashboard-cards" class="stats-grid" hidden>
                <article class="stat-card">
                    <span class="stat-icon stat-blue">LAB</span>
                    <div>
                        <p>Total laboratorium</p>
                        <strong id="total-laboratorium">0</strong>
                    </div>
                </article>
                <article class="stat-card">
                    <span class="stat-icon stat-green">PC</span>
                    <div>
                        <p>Total komputer</p>
                        <strong id="total-komputer">0</strong>
                    </div>
                </article>
                <article class="stat-card">
                    <span class="stat-icon stat-red">!</span>
                    <div>
                        <p>Komputer bermasalah</p>
                        <strong id="total-kerusakan">0</strong>
                    </div>
                </article>
                <article class="stat-card">
                    <span class="stat-icon stat-purple">USE</span>
                    <div>
                        <p>Total penggunaan</p>
                        <strong id="total-penggunaan">0</strong>
                    </div>
                </article>
            </div>

            <div id="damage-summary" class="panel" hidden>
                <div class="panel-heading">
                    <div>
                        <span class="eyebrow">Rekap kondisi</span>
                        <h2>Perawatan komputer</h2>
                    </div>
                </div>
                <div id="damage-list" class="damage-list"></div>
            </div>

            <div id="lecturer-dashboard" hidden>
                <div class="stats-grid lecturer-stats">
                    <article class="stat-card">
                        <span class="stat-icon stat-blue">PG</span>
                        <div>
                            <p>Reservasi menunggu</p>
                            <strong id="lecturer-pending-reservations">0</strong>
                        </div>
                    </article>
                    <article class="stat-card">
                        <span class="stat-icon stat-green">OK</span>
                        <div>
                            <p>Reservasi disetujui</p>
                            <strong id="lecturer-approved-reservations">0</strong>
                        </div>
                    </article>
                    <article class="stat-card">
                        <span class="stat-icon stat-purple">JD</span>
                        <div>
                            <p>Jadwal mendatang</p>
                            <strong id="lecturer-upcoming-schedules">0</strong>
                        </div>
                    </article>
                    <article class="stat-card">
                        <span class="stat-icon stat-red">RS</span>
                        <div>
                            <p>Total reservasi</p>
                            <strong id="lecturer-total-reservations">0</strong>
                        </div>
                    </article>
                </div>

                <div class="panel lecturer-upcoming-panel">
                    <div class="panel-heading">
                        <div>
                            <span class="eyebrow">Agenda dosen</span>
                            <h2>Reservasi mendatang</h2>
                        </div>
                        <button class="button button-secondary" type="button" data-go-tab="reservations">Lihat semua</button>
                    </div>
                    <div id="lecturer-upcoming-list" class="lecturer-upcoming-list"></div>
                </div>
            </div>
        </div>

        <div id="users-panel" class="tab-panel" hidden>
            <div class="panel">
                <div class="panel-heading panel-heading-actions">
                    <div>
                        <span class="eyebrow">Administrasi</span>
                        <h2>Manajemen Akun</h2>
                    </div>
                    <button id="add-user-button" class="button button-primary" type="button">Tambah akun</button>
                </div>
                <div id="users-loading" class="inline-loading">Memuat akun...</div>
                <div id="users-empty" class="empty-state" hidden>Belum ada akun.</div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Identitas</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="users-table-body"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="reports-panel" class="tab-panel" hidden>
            <div class="panel">
                <div class="panel-heading panel-heading-actions">
                    <div>
                        <span class="eyebrow">Analisis</span>
                        <h2>Laporan Penggunaan</h2>
                    </div>
                    <div class="topbar-actions">
                        <button id="export-reports-button" class="button button-secondary" type="button">Ekspor CSV</button>
                        <button id="export-reports-pdf" class="button button-secondary" type="button">Ekspor PDF</button>
                        <button id="export-reports-xlsx" class="button button-primary" type="button">Ekspor XLSX</button>
                    </div>
                </div>
                <form id="reports-filter-form" class="form-grid" style="padding:22px;">
                    <label>Tanggal mulai<input id="report-start" type="date"></label>
                    <label>Tanggal selesai<input id="report-end" type="date"></label>
                    <label>Laboratorium
                        <select id="report-laboratory"><option value="">Semua laboratorium</option></select>
                    </label>
                    <div class="dialog-actions full-width">
                        <button class="button button-primary" type="submit">Terapkan filter</button>
                    </div>
                </form>
                <div id="reports-loading" class="inline-loading" hidden>Memuat laporan...</div>
                <div id="reports-content" class="reports-content"></div>
            </div>
        </div>

        <div id="laboratories-panel" class="tab-panel" hidden>
            <div class="panel">
                <div class="panel-heading panel-heading-actions">
                    <div>
                        <span class="eyebrow">Data master</span>
                        <h2>Laboratorium</h2>
                    </div>
                    <button id="add-laboratory-button" class="button button-primary" type="button" hidden>Tambah laboratorium</button>
                </div>

                <div class="toolbar">
                    <label class="search-field">
                        <span>Cari laboratorium</span>
                        <input id="laboratory-search" type="search" placeholder="Nama atau lokasi">
                    </label>
                    <button id="clear-laboratory-filter" class="button button-ghost" type="button">Hapus filter</button>
                </div>

                <div id="laboratory-loading" class="inline-loading">Memuat laboratorium...</div>
                <div id="laboratory-empty" class="empty-state" hidden>
                    Tidak ada laboratorium yang cocok. Hapus filter untuk melihat daftar awal.
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Lokasi</th>
                                <th>Kapasitas</th>
                                <th class="actions-column">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="laboratory-table-body"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="computers-panel" class="tab-panel" hidden>
            <div class="panel">
                <div class="panel-heading panel-heading-actions">
                    <div>
                        <span class="eyebrow">Data perangkat</span>
                        <h2>Komputer</h2>
                    </div>
                    <button id="add-computer-button" class="button button-primary" type="button" hidden>Tambah komputer</button>
                </div>

                <div class="toolbar">
                    <label class="search-field">
                        <span>Cari komputer</span>
                        <input id="computer-search" type="search" placeholder="Kode, nama, atau laboratorium">
                    </label>
                    <label>
                        <span>Kondisi</span>
                        <select id="computer-condition-filter">
                            <option value="">Semua kondisi</option>
                            <option value="baik">Baik</option>
                            <option value="rusak">Rusak</option>
                            <option value="perbaikan">Perbaikan</option>
                        </select>
                    </label>
                    <button id="clear-computer-filter" class="button button-ghost" type="button">Hapus filter</button>
                </div>

                <div id="computer-loading" class="inline-loading">Memuat komputer...</div>
                <div id="computer-empty" class="empty-state" hidden>
                    Tidak ada komputer yang cocok. Hapus filter untuk melihat daftar awal.
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>Laboratorium</th>
                                <th>Kondisi</th>
                                <th class="actions-column">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="computer-table-body"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="schedules-panel" class="tab-panel" hidden>
            <div class="panel">
                <div class="panel-heading panel-heading-actions">
                    <div>
                        <span class="eyebrow">Operasional</span>
                        <h2>Jadwal Penggunaan</h2>
                    </div>
                </div>

                <form id="schedule-form" class="form-grid" style="padding:22px;">
                    <label class="full-width">Laboratorium
                        <select id="schedule-laboratory" required>
                            <option value="">Pilih laboratorium</option>
                        </select>
                    </label>
                    <label>Tanggal penggunaan<input id="schedule-date" type="date" required></label>
                    <label>Jam mulai<input id="schedule-start" type="time" required></label>
                    <label>Jam selesai<input id="schedule-end" type="time" required></label>
                    <label class="full-width">Keperluan<textarea id="schedule-purpose" rows="3" maxlength="1000" required></textarea></label>
                    <p id="schedule-form-error" class="form-error full-width" hidden></p>
                    <div class="full-width dialog-actions">
                        <button id="schedule-submit" class="button button-primary" type="submit">Ajukan jadwal</button>
                    </div>
                </form>

                <div id="schedule-loading" class="inline-loading">Memuat jadwal penggunaan...</div>
                <div id="schedule-empty" class="empty-state" hidden>Belum ada jadwal penggunaan.</div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Waktu</th>
                                <th>Laboratorium</th>
                                <th>Keperluan</th>
                                <th>Pemohon</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="schedule-table-body"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="reservations-panel" class="tab-panel" hidden>
            <div class="panel">
                <div class="panel-heading">
                    <div>
                        <span class="eyebrow">Pengajuan jadwal</span>
                        <h2>Ajukan reservasi laboratorium</h2>
                    </div>
                </div>

                <form id="reservation-form" class="form-grid" style="padding: 22px;">
                    <label class="full-width">
                        Laboratorium
                        <select id="reservation-lab" name="lab_id" required>
                            <option value="">Pilih laboratorium</option>
                        </select>
                    </label>
                    <fieldset id="reservation-computer-fieldset" class="full-width">
                        <legend>Pilih komputer</legend>
                        <div id="reservation-computer-list" class="computer-choice-list">
                            Pilih laboratorium untuk memuat komputer.
                        </div>
                    </fieldset>
                    <label>
                        Tanggal pemakaian
                        <input id="reservation-date" name="tanggal_pakai" type="date" required>
                    </label>
                    <label>
                        Jumlah peserta
                        <input id="reservation-participants" name="jumlah_peserta" type="number" min="1" value="1" required>
                    </label>
                    <label>
                        Jam mulai
                        <input id="reservation-start" name="jam_mulai" type="time" required>
                    </label>
                    <label>
                        Jam selesai
                        <input id="reservation-end" name="jam_selesai" type="time" required>
                    </label>
                    <label class="full-width">
                        Keperluan
                        <textarea id="reservation-purpose" name="keperluan" rows="3" maxlength="1000" required></textarea>
                    </label>
                    <p id="reservation-error" class="form-error full-width" hidden></p>
                    <div class="full-width dialog-actions">
                        <button id="reservation-submit" class="button button-primary" type="submit">Ajukan reservasi</button>
                    </div>
                </form>
                <div class="reservation-status-guide" aria-label="Alur status reservasi">
                    <span><b>1</b> Ajukan</span>
                    <span><b>2</b> Menunggu</span>
                    <span><b>3</b> Diproses petugas</span>
                    <span><b>4</b> Disetujui atau ditolak</span>
                </div>
            </div>

            <div class="panel">
                <div class="panel-heading">
                    <div>
                        <span class="eyebrow">Riwayat pengajuan</span>
                        <h2>Reservasi saya</h2>
                    </div>
                </div>
                <div id="reservation-loading" class="inline-loading">Memuat reservasi...</div>
                <div id="reservation-empty" class="empty-state" hidden>Belum ada reservasi.</div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Laboratorium</th>
                                <th>Keperluan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="reservation-table-body"></tbody>
                    </table>
                </div>
        </div>

    <dialog id="reservation-detail-dialog" class="dialog">
        <div class="dialog-heading">
            <h2>Detail reservasi</h2>
            <button class="icon-button" type="button" data-close-dialog="reservation-detail-dialog" aria-label="Tutup">&times;</button>
        </div>
        <div id="reservation-detail-content"></div>
    </dialog>
    </section>

    <dialog id="laboratory-dialog" class="dialog">
        <form id="laboratory-form" method="dialog">
            <div class="dialog-heading">
                <h2 id="laboratory-dialog-title">Tambah laboratorium</h2>
                <button class="icon-button" type="button" data-close-dialog="laboratory-dialog" aria-label="Tutup">&times;</button>
            </div>
            <input id="laboratory-id" type="hidden">
            <div class="form-grid">
                <label class="full-width">
                    Nama laboratorium
                    <input id="laboratory-name" name="nama_laboratorium" required>
                </label>
                <label class="full-width">
                    Lokasi
                    <input id="laboratory-location" name="lokasi">
                </label>
                <label class="full-width">
                    Kapasitas
                    <input id="laboratory-capacity" name="kapasitas" type="number" min="0" value="0">
                </label>
            </div>
            <p id="laboratory-form-error" class="form-error" hidden></p>
            <div class="dialog-actions">
                <button class="button button-secondary" type="button" data-close-dialog="laboratory-dialog">Batal</button>
                <button id="laboratory-submit" class="button button-primary" type="submit">Simpan</button>
            </div>
        </form>
    </dialog>

    <dialog id="user-dialog" class="dialog">
        <form id="user-form" class="form-grid">
            <div class="dialog-heading full-width">
                <h2 id="user-dialog-title">Edit akun</h2>
                <button class="icon-button" type="button" data-close-dialog="user-dialog" aria-label="Tutup">&times;</button>
            </div>
            <input id="user-id" type="hidden">
            <label class="full-width">Nama<input id="user-name" required maxlength="255"></label>
            <label class="full-width">Email<input id="user-email" type="email" required maxlength="255"></label>
            <label>Identitas<input id="user-identity" maxlength="30"></label>
            <label>Role
                <select id="user-role" required>
                    <option value="admin">Admin</option>
                    <option value="petugas_lab">Petugas Lab</option>
                    <option value="dosen">Dosen</option>
                    <option value="mahasiswa">Mahasiswa</option>
                </select>
            </label>
            <label class="full-width">
                <input id="user-active" type="checkbox"> Akun aktif
            </label>
            <div id="user-password-fields" class="full-width form-grid" hidden>
                <label>Password baru<input id="user-password" type="password" minlength="8" autocomplete="new-password"></label>
                <label>Konfirmasi password<input id="user-password-confirmation" type="password" minlength="8" autocomplete="new-password"></label>
            </div>
            <p id="user-error" class="form-error full-width" hidden></p>
            <div class="full-width dialog-actions">
                <button id="reset-user-password-button" class="button button-secondary" type="button">Reset password</button>
                <button id="user-submit" class="button button-primary" type="submit">Simpan</button>
            </div>
        </form>
    </dialog>

    <dialog id="notification-dialog" class="dialog notification-dialog">
        <div class="dialog-heading">
            <h2>Notifikasi</h2>
            <button class="icon-button" type="button" data-close-dialog="notification-dialog" aria-label="Tutup">&times;</button>
        </div>
        <div class="notification-actions">
            <button id="mark-all-notifications" class="button button-secondary" type="button">Tandai semua dibaca</button>
        </div>
        <div id="notification-list" class="notification-list">
            Memuat notifikasi...
        </div>
    </dialog>

    <dialog id="profile-dialog" class="dialog profile-dialog">
        <div class="dialog-heading">
            <h2>Profil &amp; Akun</h2>
            <button class="icon-button" type="button" data-close-dialog="profile-dialog" aria-label="Tutup">&times;</button>
        </div>

        <div class="profile-dialog-content">
            <form id="profile-form" class="form-grid">
                <label class="full-width">
                    Nama
                    <input id="profile-name" name="name" required maxlength="255">
                </label>
                <label class="full-width">
                    Email
                    <input id="profile-email" name="email" type="email" required maxlength="255">
                </label>
                <div class="full-width profile-meta">
                    <span>Identitas: <strong id="profile-identity">-</strong></span>
                    <span>Role: <strong id="profile-role">-</strong></span>
                </div>
                <p id="profile-error" class="form-error full-width" hidden></p>
                <div class="full-width dialog-actions">
                    <button id="profile-submit" class="button button-primary" type="submit">Simpan profil</button>
                </div>
            </form>

            <form id="password-form" class="form-grid">
                <h3 class="full-width">Ganti password</h3>
                <label class="full-width">
                    Password saat ini
                    <input id="current-password" name="current_password" type="password" required autocomplete="current-password">
                </label>
                <label class="full-width">
                    Password baru
                    <input id="new-password" name="password" type="password" minlength="8" required autocomplete="new-password">
                </label>
                <label class="full-width">
                    Konfirmasi password baru
                    <input id="new-password-confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">
                </label>
                <p id="password-error" class="form-error full-width" hidden></p>
                <div class="full-width dialog-actions">
                    <button id="password-submit" class="button button-secondary" type="submit">Ganti password</button>
                </div>
            </form>
        </div>
    </dialog>

    <dialog id="computer-dialog" class="dialog">
        <form id="computer-form" method="dialog">
            <div class="dialog-heading">
                <h2 id="computer-dialog-title">Tambah komputer</h2>
                <button class="icon-button" type="button" data-close-dialog="computer-dialog" aria-label="Tutup">&times;</button>
            </div>
            <input id="computer-id" type="hidden">
            <div class="form-grid">
                <label>
                    Kode komputer
                    <input id="computer-code" name="kode_komputer" required pattern="[A-Za-z0-9_-]+">
                </label>
                <label>
                    Nama komputer
                    <input id="computer-name" name="nama_komputer">
                </label>
                <label>
                    Laboratorium
                    <select id="computer-laboratory" name="laboratorium_id" required></select>
                </label>
                <label>
                    Kondisi
                    <select id="computer-condition" name="kondisi" required>
                        <option value="baik">Baik</option>
                        <option value="rusak">Rusak</option>
                        <option value="perbaikan">Perbaikan</option>
                    </select>
                </label>
                <label class="full-width">
                    Merk
                    <input id="computer-brand" name="merk">
                </label>
                <label class="full-width">
                    Spesifikasi
                    <textarea id="computer-specification" name="spesifikasi" rows="3"></textarea>
                </label>
            </div>
            <p id="computer-form-error" class="form-error" hidden></p>
            <div class="dialog-actions">
                <button class="button button-secondary" type="button" data-close-dialog="computer-dialog">Batal</button>
                <button id="computer-submit" class="button button-primary" type="submit">Simpan</button>
            </div>
        </form>
    </dialog>
@endsection