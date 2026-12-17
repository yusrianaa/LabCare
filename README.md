# LabCare — Sistem Manajemen Reservasi & Inventaris Laboratorium

Aplikasi manajemen reservasi laboratorium komputer, inventaris perangkat keras, jadwal penggunaan, dan kontrol akses berbasis peran (*Role-Based Access Control* / RBAC) dengan backend **Laravel REST API** (Sanctum + RBAC) dan **Frontend SPA JavaScript**.

## Arsitektur & Fitur Utama

- **Autentikasi & Otorisasi (RBAC):** Perlindungan *endpoint* menggunakan token **Laravel Sanctum** serta validasi hak akses sesuai peran pengguna (`401` jika belum terautentikasi, `403` jika peran tidak diizinkan), dilengkapi penanganan otomatis sesi tidak valid (`401`) di frontend melalui *helper* `api()` dan fungsi `clearSession()` serta penyesuaian tampilan/aksi sesuai `role`.
- **Manajemen Master Data & Dashboard:** Pengelolaan data laboratorium (`labs`), komputer laboratorium (`lab-computers`), dan jadwal laboratorium (`lab-schedules`), ditambah UI dashboard statistik, pencarian/filter, tampilan kondisi *loading* dan *empty state*, serta tata letak responsif.
- **Manajemen Reservasi & Aturan Bisnis:** Pembuatan reservasi, persetujuan (`approve`), penolakan (`reject`), dan penyelesaian (`complete`) dengan validasi jadwal/kapasitas serta jam mulai/selesai, pencegahan pengisian `approved_by` secara manual, pemilihan unit komputer, persistensi status setelah halaman dimuat ulang, serta konsistensi transaksi database.
- **Standarisasi Respons & Penanganan Error:** Format respons JSON yang konsisten serta penanganan status HTTP yang jelas (`200`, `201`, `401`, `403`, `404`, `409`, `422`).

## Pembagian Tugas & Kontribusi Tim UAS

| Anggota | Dasar Kontribusi Milestone 1 | Tanggung Jawab UAS & Bukti yang Dikumpulkan |
| :--- | :--- | :--- |
| **veritavlynn** | Setup Laravel/database, *migration*, model, *seeder*, `.env.example` | Fondasi integrasi dan rilis: menyiapkan *layout*/layanan pemanggilan API bersama, akun dan data uji, membantu *deployment*, mengukur kinerja sebelum/sesudah satu optimasi, serta mencatat pengujian pada perangkat/browser kedua dan panduan *setup*. |
| **zalsanaura** | CRUD entitas master dan dashboard | Dashboard dan data master: membuat UI dashboard, CRUD laboratorium/komputer, pencarian/filter, tampilan kosong/*loading*, dan responsif, menguji **U07**, serta menulis bagian laporan tentang dashboard/master data beserta *screenshot*. |
| **rheginamentari14-star** | Aturan bisnis, validasi, dan transaksi reservasi | Pengajuan reservasi: membuat UI formulir, validasi, pesan *error*, dan mempertahankan isian yang benar, menguji **U01–U03** (termasuk benturan jadwal dan jam selesai tidak valid), serta mencatat satu *debugging* aturan reservasi. |
| **tasyaa-123** | Alur status reservasi dan detail komputer | Daftar dan proses reservasi: membuat daftar/detail, pemilihan komputer, status, serta *approve*/*reject* oleh petugas, menguji **U06** dan persistensi status setelah halaman dimuat ulang, serta menulis panduan alur mahasiswa dan petugas. |
| **yusrianaa** | Autentikasi Sanctum/RBAC; dokumentasi dan Postman | Login dan akses: mengintegrasikan token, tampilan berdasarkan *role*, dan memastikan tindakan terbatas tetap diperiksa server, menguji **U04–U05** (`401`/`403`), menyusun kontrak API/Postman, mengompilasi `README.md`, serta mengoordinasikan *slide* dan demo. |

## Hak Akses per Peran (`role`)

| Role | Kelola Master Lab & Jadwal | Kelola Komputer | Ajukan Reservasi | Approve / Reject Reservasi | Akses Dashboard Statistik |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **admin** | Ya | Ya | Ya | Ya | Ya |
| **petugas_lab** | Tidak | Ya | Ya | Ya | Ya |
| **dosen** | Tidak | Tidak | Ya | Tidak | Sesuai izin *endpoint* |
| **mahasiswa** | Tidak | Tidak | Ya | Tidak | Sesuai izin *endpoint* |

## Instalasi & Menjalankan Proyek

### 1. Backend (Laravel)

Masuk ke direktori proyek:

```bash
cd C:\Users\LENOVO\LabCare
