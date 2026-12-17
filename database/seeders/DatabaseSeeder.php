<?php

namespace Database\Seeders;

use App\Models\Computer;
use App\Models\LabSchedule;
use App\Models\Laboratory;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use App\Models\UsageSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \LogicException('DatabaseSeeder contains development demo data and may only run locally or in tests.');
        }

        DB::transaction(function (): void {
            $admin = User::firstOrCreate(
                ['email' => 'admin@labcare.test'],
                [
                    'name' => 'Admin LabCare',
                    'nim_nidn' => 'ADM001',
                    'role' => 'admin',
                    'password' => Hash::make('password123'),
                ]
            );

            $petugas = User::firstOrCreate(
                ['email' => 'petugas@labcare.test'],
                [
                    'name' => 'Petugas Lab Utama',
                    'nim_nidn' => 'PTG001',
                    'role' => 'petugas_lab',
                    'password' => Hash::make('password123'),
                ]
            );

            $dosen = User::firstOrCreate(
                ['email' => 'dosen@labcare.test'],
                [
                    'name' => 'Dosen Pengampu Dummy',
                    'nim_nidn' => '0912018801',
                    'role' => 'dosen',
                    'password' => Hash::make('password123'),
                ]
            );

            User::firstOrCreate(
                ['email' => 'mahasiswa@labcare.test'],
                [
                    'name' => 'Mahasiswa Praktikan Dummy',
                    'nim_nidn' => '25010001',
                    'role' => 'mahasiswa',
                    'password' => Hash::make('password123'),
                ]
            );

            $lab1 = Laboratory::firstOrCreate(
                ['kode_lab' => 'LAB-RPL-01'],
                [
                    'nama_laboratorium' => 'Laboratorium Rekayasa Perangkat Lunak',
                    'lokasi' => 'Gedung Informatika Lt. 2',
                    'kapasitas' => 30,
                    'status' => 'aktif',
                ]
            );

            $lab2 = Laboratory::firstOrCreate(
                ['kode_lab' => 'LAB-JAR-02'],
                [
                    'nama_laboratorium' => 'Laboratorium Jaringan & Sistem',
                    'lokasi' => 'Gedung Informatika Lt. 3',
                    'kapasitas' => 25,
                    'status' => 'aktif',
                ]
            );

            $pc1 = Computer::firstOrCreate(
                ['kode_komputer' => 'PC-01'],
                [
                    'laboratorium_id' => $lab1->id,
                    'nama_komputer' => 'PC-01',
                    'spesifikasi' => 'Core i5, RAM 16GB, SSD 512GB',
                    'kondisi' => 'baik',
                ]
            );

            $pc2 = Computer::firstOrCreate(
                ['kode_komputer' => 'PC-02'],
                [
                    'laboratorium_id' => $lab1->id,
                    'nama_komputer' => 'PC-02',
                    'spesifikasi' => 'Core i5, RAM 16GB, SSD 512GB',
                    'kondisi' => 'baik',
                ]
            );

            Computer::firstOrCreate(
                ['kode_komputer' => 'PC-03'],
                [
                    'laboratorium_id' => $lab1->id,
                    'nama_komputer' => 'PC-03',
                    'spesifikasi' => 'Core i5, RAM 8GB, SSD 256GB',
                    'kondisi' => 'perbaikan',
                ]
            );

            Computer::firstOrCreate(
                ['kode_komputer' => 'NET-01'],
                [
                    'laboratorium_id' => $lab2->id,
                    'nama_komputer' => 'NET-01',
                    'spesifikasi' => 'Ryzen 5, RAM 16GB, Dual LAN',
                    'kondisi' => 'baik',
                ]
            );

            LabSchedule::firstOrCreate(
                [
                    'lab_id' => $lab1->id,
                    'hari' => 'senin',
                    'jam_mulai' => '08:00:00',
                    'kegiatan' => 'Praktikum Pengembangan Web',
                ],
                [
                    'jam_selesai' => '10:30:00',
                    'penanggung_jawab' => $dosen->name,
                ]
            );

            UsageSchedule::firstOrCreate(
                [
                    'laboratorium_id' => $lab1->id,
                    'user_id' => $dosen->id,
                    'tanggal_penggunaan' => now()->addDay()->toDateString(),
                    'waktu_mulai' => '08:00',
                ],
                [
                    'waktu_selesai' => '10:00',
                    'keperluan' => 'Praktikum Pengembangan Web',
                    'status' => 'disetujui',
                ]
            );

            UsageSchedule::firstOrCreate(
                [
                    'laboratorium_id' => $lab2->id,
                    'user_id' => $petugas->id,
                    'tanggal_penggunaan' => now()->addDays(2)->toDateString(),
                    'waktu_mulai' => '13:00',
                ],
                [
                    'waktu_selesai' => '15:00',
                    'keperluan' => 'Pemeliharaan dan pengujian jaringan',
                    'status' => 'menunggu',
                ]
            );

            $reservation = Reservation::firstOrCreate(
                [
                    'user_id' => $dosen->id,
                    'lab_id' => $lab1->id,
                    'keperluan' => 'Sesi asistensi proyek kelompok',
                ],
                [
                    'tanggal_pakai' => now()->addDay()->toDateString(),
                    'jam_mulai' => '13:00:00',
                    'jam_selesai' => '15:00:00',
                    'jumlah_peserta' => 2,
                    'status' => 'approved',
                    'approved_by' => $petugas->id,
                ]
            );

            ReservationDetail::firstOrCreate(
                [
                    'reservation_id' => $reservation->id,
                    'lab_computer_id' => $pc1->id,
                ],
                ['catatan_kondisi' => 'Siap digunakan']
            );

            ReservationDetail::firstOrCreate(
                [
                    'reservation_id' => $reservation->id,
                    'lab_computer_id' => $pc2->id,
                ],
                ['catatan_kondisi' => 'Siap digunakan']
            );
        });
    }
}
