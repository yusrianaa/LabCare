<?php

namespace Database\Seeders;

<<<<<<< HEAD
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
=======
use App\Models\Lab;
use App\Models\LabComputer;
use App\Models\LabSchedule;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin LabCare',
            'email' => 'admin@labcare.test',
            'nim_nidn' => 'ADM001',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);

        $petugas = User::create([
            'name' => 'Petugas Lab Utama',
            'email' => 'petugas@labcare.test',
            'nim_nidn' => 'PTG001',
            'role' => 'petugas_lab',
            'password' => Hash::make('password123'),
        ]);

        $dosen = User::create([
            'name' => 'Dosen Pengampu Dummy',
            'email' => 'dosen@labcare.test',
            'nim_nidn' => '0912018801',
            'role' => 'dosen',
            'password' => Hash::make('password123'),
        ]);

        $mahasiswa = User::create([
            'name' => 'Mahasiswa Praktikan Dummy',
            'email' => 'mahasiswa@labcare.test',
            'nim_nidn' => '25010001',
            'role' => 'mahasiswa',
            'password' => Hash::make('password123'),
        ]);

        $lab1 = Lab::create([
            'kode_lab' => 'LAB-RPL-01',
            'nama_lab' => 'Laboratorium Rekayasa Perangkat Lunak',
            'lokasi' => 'Gedung Informatika Lt. 2',
            'kapasitas' => 30,
            'status' => 'aktif',
        ]);

        $lab2 = Lab::create([
            'kode_lab' => 'LAB-JAR-02',
            'nama_lab' => 'Laboratorium Jaringan & Sistem',
            'lokasi' => 'Gedung Informatika Lt. 3',
            'kapasitas' => 25,
            'status' => 'aktif',
        ]);

        $pc1 = LabComputer::create([
            'lab_id' => $lab1->id,
            'nomor_unit' => 'PC-01',
            'spesifikasi' => 'Core i5, RAM 16GB, SSD 512GB',
            'kondisi' => 'baik',
        ]);

        $pc2 = LabComputer::create([
            'lab_id' => $lab1->id,
            'nomor_unit' => 'PC-02',
            'spesifikasi' => 'Core i5, RAM 16GB, SSD 512GB',
            'kondisi' => 'baik',
        ]);

        LabComputer::create([
            'lab_id' => $lab1->id,
            'nomor_unit' => 'PC-03',
            'spesifikasi' => 'Core i5, RAM 8GB, SSD 256GB',
            'kondisi' => 'perbaikan',
        ]);

        LabComputer::create([
            'lab_id' => $lab2->id,
            'nomor_unit' => 'NET-01',
            'spesifikasi' => 'Ryzen 5, RAM 16GB, Dual LAN',
            'kondisi' => 'baik',
        ]);

        LabSchedule::create([
            'lab_id' => $lab1->id,
            'hari' => 'senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:30:00',
            'kegiatan' => 'Praktikum Pengembangan Web',
            'penanggung_jawab' => $dosen->name,
        ]);

        $reservation = Reservation::create([
            'user_id' => $dosen->id,
            'lab_id' => $lab1->id,
            'tanggal_pakai' => now()->addDay()->toDateString(),
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'keperluan' => 'Sesi asistensi proyek kelompok',
            'jumlah_peserta' => 2,
            'status' => 'approved',
            'approved_by' => $petugas->id,
        ]);

        ReservationDetail::create([
            'reservation_id' => $reservation->id,
            'lab_computer_id' => $pc1->id,
            'catatan_kondisi' => 'Siap digunakan',
        ]);

        ReservationDetail::create([
            'reservation_id' => $reservation->id,
            'lab_computer_id' => $pc2->id,
            'catatan_kondisi' => 'Siap digunakan',
        ]);
    }
}
>>>>>>> origin/main
