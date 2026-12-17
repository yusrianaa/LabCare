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
            </form>
        </div>
    </section>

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