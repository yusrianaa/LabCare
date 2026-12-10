<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaboratoriumKomputerTest extends TestCase
{
    use RefreshDatabase;

    public function test_laboratorium_crud_api(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum');

        $create = $this->postJson('/api/laboratorium', [
            'nama_laboratorium' => 'Laboratorium Jaringan',
            'lokasi' => 'Gedung A',
            'kapasitas' => 30,
        ]);

        $create->assertCreated()
            ->assertJsonPath('nama_laboratorium', 'Laboratorium Jaringan');

        $laboratorium = Laboratory::firstOrFail();

        $this->getJson("/api/laboratorium/{$laboratorium->id}")
            ->assertOk()
            ->assertJsonPath('nama_laboratorium', 'Laboratorium Jaringan');

        $this->putJson("/api/laboratorium/{$laboratorium->id}", [
            'lokasi' => 'Gedung B',
        ])->assertOk()->assertJsonPath('lokasi', 'Gedung B');

        $this->deleteJson("/api/laboratorium/{$laboratorium->id}")
            ->assertNoContent();
    }

    public function test_komputer_crud_relationship_and_validation(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum');

        $laboratorium = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium RPL',
            'lokasi' => 'Gedung C',
            'kapasitas' => 20,
        ]);

        $create = $this->postJson('/api/komputer', [
            'laboratorium_id' => $laboratorium->id,
            'kode_komputer' => 'PC-001',
            'nama_komputer' => 'PC Pengajar',
            'kondisi' => 'baik',
        ]);

        $create->assertCreated()
            ->assertJsonPath('kode_komputer', 'PC-001')
            ->assertJsonPath('laboratorium.nama_laboratorium', 'Laboratorium RPL');

        $this->postJson('/api/komputer', [
            'laboratorium_id' => $laboratorium->id,
            'kode_komputer' => 'PC-001',
            'kondisi' => 'baik',
        ])->assertUnprocessable();

        $this->postJson('/api/komputer', [
            'laboratorium_id' => $laboratorium->id,
            'kode_komputer' => 'PC@002',
            'kondisi' => 'rusak',
        ])->assertUnprocessable();

        $this->postJson('/api/komputer', [
            'laboratorium_id' => $laboratorium->id,
            'kode_komputer' => 'PC-002',
            'kondisi' => 'tidak-valid',
        ])->assertUnprocessable();
    }
}
