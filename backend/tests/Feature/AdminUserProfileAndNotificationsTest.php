<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminUserProfileAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_users_role_column_was_dropped_and_notifications_table_exists(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertTrue(Schema::hasTable('notifications'));
    }

    public function test_only_admin_can_access_admin_user_endpoints_and_admin_cannot_access_applications(): void
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('pemohon');

        $penilai = User::factory()->create();
        $penilai->assignRole('penilai');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        Sanctum::actingAs($pemohon);
        $this->getJson('/api/v1/admin/users')->assertStatus(403);

        Sanctum::actingAs($penilai);
        $this->getJson('/api/v1/admin/users')->assertStatus(403);

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/admin/users')->assertOk();
        $this->getJson('/api/v1/applications')->assertStatus(403);
        $this->getJson('/api/v1/export/applications')->assertStatus(403);
    }

    public function test_admin_can_create_update_deactivate_and_reset_password_with_token_revocation(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        Sanctum::actingAs($admin);

        // Cannot deactivate or demote self
        $this->patchJson("/api/v1/admin/users/{$admin->id}", ['is_active' => false])
            ->assertStatus(422);
        $this->patchJson("/api/v1/admin/users/{$admin->id}", ['role' => 'pemohon'])
            ->assertStatus(422);
        $this->postJson("/api/v1/admin/users/{$admin->id}/reset-password", [
            'password'              => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertStatus(422);

        // Create penilai user
        $createRes = $this->postJson('/api/v1/admin/users', [
            'name'     => 'Penilai Baru',
            'email'    => 'penilai.baru@example.test',
            'password' => 'Secret1234',
            'role'     => 'penilai',
        ])->assertCreated()
            ->assertJsonPath('data.role', 'penilai')
            ->assertJsonPath('data.is_active', true);

        $createdId = $createRes->json('data.id');
        $createdUser = User::findOrFail($createdId);
        $token = $createdUser->createToken('device-1')->plainTextToken;

        // Deactivating revokes tokens
        $this->patchJson("/api/v1/admin/users/{$createdId}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertSame(0, $createdUser->tokens()->count());

        // Reactivate and issue another token, then reset password
        $this->patchJson("/api/v1/admin/users/{$createdId}", ['is_active' => true])->assertOk();
        $createdUser->createToken('device-2');

        $this->postJson("/api/v1/admin/users/{$createdId}/reset-password", [
            'password'              => 'ResetPass123',
            'password_confirmation' => 'ResetPass123',
        ])->assertOk();

        $this->assertSame(0, $createdUser->tokens()->count());
        $this->assertTrue(Hash::check('ResetPass123', $createdUser->fresh()->password));
        $this->assertNotEmpty($token);
    }

    public function test_user_can_update_own_profile_and_password_revoking_other_tokens(): void
    {
        $pemohon = User::factory()->create([
            'password' => Hash::make('OldPass123'),
        ]);
        $pemohon->assignRole('pemohon');

        $currentToken = $pemohon->createToken('current')->plainTextToken;
        $otherToken = $pemohon->createToken('other')->plainTextToken;
        $this->assertSame(2, $pemohon->tokens()->count());

        $this->withHeader('Authorization', 'Bearer '.$currentToken)
            ->putJson('/api/v1/profile', ['name' => 'Nama Diperbarui'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Diperbarui');

        $this->withHeader('Authorization', 'Bearer '.$currentToken)
            ->putJson('/api/v1/profile/password', [
                'current_password'      => 'WrongPass123',
                'password'              => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])->assertStatus(422);

        $this->withHeader('Authorization', 'Bearer '.$currentToken)
            ->putJson('/api/v1/profile/password', [
                'current_password'      => 'OldPass123',
                'password'              => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])->assertOk();

        // Only current token remains
        $this->assertSame(1, $pemohon->tokens()->count());
        $this->assertNotEmpty($otherToken);
    }

    public function test_submit_and_review_create_database_notifications_and_prevent_idor(): void
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('pemohon');

        $penilai = User::factory()->create();
        $penilai->assignRole('penilai');

        $app = Application::create([
            'code'          => 'PMH-2026-000100',
            'applicant_id'  => $pemohon->id,
            'title'         => 'Permohonan Uji Notifikasi',
            'document_type' => 'SLF',
            'status'        => ApplicationStatus::Draft,
        ]);

        // Pemohon submits -> penilai receives notification
        Sanctum::actingAs($pemohon);
        $this->postJson("/api/v1/applications/{$app->id}/submit")->assertOk();

        Sanctum::actingAs($penilai);
        $penilaiNotifs = $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $penilaiNotifId = $penilaiNotifs->json('data.0.id');
        $this->assertSame('Permohonan Baru Masuk', $penilaiNotifs->json('data.0.data.title'));

        // Pemohon cannot mark penilai's notification as read
        Sanctum::actingAs($pemohon);
        $this->postJson("/api/v1/notifications/{$penilaiNotifId}/read")->assertStatus(404);

        // Penilai marks own notification read, then approves -> pemohon receives notification
        Sanctum::actingAs($penilai);
        $this->postJson("/api/v1/notifications/{$penilaiNotifId}/read")
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->postJson("/api/v1/applications/{$app->id}/review", [
            'decision' => ApplicationStatus::Approved->value,
            'note'     => 'Lengkap',
        ])->assertOk();

        Sanctum::actingAs($pemohon);
        $pemohonNotifs = $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->assertSame('Permohonan Disetujui', $pemohonNotifs->json('data.0.data.title'));

        $this->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }
}

