<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_account_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@example.test',
            'password' => Hash::make('password123'),
            'active' => false,
        ]);

        $this->postJson('/api/login', [
            'email' => 'inactive@example.test',
            'password' => 'password123',
        ])->assertForbidden();
    }

    public function test_existing_token_is_rejected_after_account_is_deactivated(): void
    {
        $user = User::factory()->create(['role' => 'dosen', 'active' => true]);
        Sanctum::actingAs($user);

        $user->update(['active' => false]);

        $this->getJson('/api/profile')->assertForbidden();
    }

    public function test_non_admin_cannot_manage_users(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);
        Sanctum::actingAs($dosen);

        $this->getJson('/api/users')->assertForbidden();
    }

    public function test_admin_can_create_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'active' => true]);
        Sanctum::actingAs($admin);

        $this->postJson('/api/users', [
            'name' => 'Dosen Baru',
            'email' => 'dosen-baru@example.test',
            'nim_nidn' => '19700101',
            'role' => 'dosen',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.email', 'dosen-baru@example.test');

        $this->assertDatabaseHas('users', [
            'email' => 'dosen-baru@example.test',
            'role' => 'dosen',
        ]);
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'active' => true]);
        Sanctum::actingAs($admin);

        $this->putJson("/api/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'nim_nidn' => $admin->nim_nidn,
            'role' => 'admin',
            'active' => false,
        ])->assertStatus(422);
    }
}
