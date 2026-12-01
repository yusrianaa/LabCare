\# LabCare — Backend REST API



Backend REST API untuk manajemen laboratorium, perangkat komputer laboratorium, jadwal penggunaan, dan reservasi laboratorium berbasis \*\*Laravel\*\* dengan autentikasi \*\*Laravel Sanctum\*\* dan pembatasan akses berbasis peran (\*\*RBAC\*\*).



\## Arsitektur \& Fitur Utama

\- \*\*Autentikasi \& Otorisasi (RBAC):\*\* Perlindungan endpoint menggunakan token Laravel Sanctum serta validasi hak akses sesuai peran pengguna (`401` jika belum terautentikasi, `403` jika peran tidak diizinkan).

\- \*\*Manajemen Master Data:\*\* Pengelolaan data laboratorium (`labs`), komputer laboratorium (`lab-computers`), dan jadwal laboratorium (`lab-schedules`).

\- \*\*Manajemen Reservasi \& Aturan Bisnis:\*\* Pembuatan reservasi, persetujuan (`approve`), dan penyelesaian (`complete`) dengan validasi jadwal/kapasitas, pencegahan pengisian `approved\_by` secara manual, serta konsistensi transaksi database.

\- \*\*Standarisasi Respons \& Penanganan Error:\*\* Format respons JSON yang konsisten serta penanganan status HTTP yang jelas (`200`, `201`, `401`, `403`, `404`, `409`, `422`).



\## Instalasi \& Menjalankan Proyek

1\. Masuk ke direktori proyek:

&#x20;  ```bash

&#x20;  cd C:\\Users\\LENOVO\\LabCare

