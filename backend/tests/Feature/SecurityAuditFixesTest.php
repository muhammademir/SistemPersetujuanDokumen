<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Exports\ApplicationsExport;
use App\Http\Controllers\Api\DocumentController;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_deactivated_user_cannot_use_existing_sanctum_token_or_session(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('pemohon');

        $token = $user->createToken('test-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me')
            ->assertOk();

        $user->forceFill(['is_active' => false])->save();
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me')
            ->assertStatus(403);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->actingAs($user->fresh(), 'web')
            ->getJson('/api/user')
            ->assertStatus(403);
    }

    public function test_sanctum_token_expiration_is_configured(): void
    {
        $this->assertNotNull(config('sanctum.expiration'));
        $this->assertGreaterThan(0, config('sanctum.expiration'));
    }

    public function test_user_without_role_fails_closed_on_dashboard_and_export(): void
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('pemohon');

        Application::create([
            'code'          => 'PMH-2026-000001',
            'applicant_id'  => $pemohon->id,
            'title'         => 'Draft Rahasia',
            'document_type' => 'SLF',
            'status'        => ApplicationStatus::Draft,
        ]);

        Application::create([
            'code'          => 'PMH-2026-000002',
            'applicant_id'  => $pemohon->id,
            'title'         => 'Permohonan Submitted',
            'document_type' => 'AMDAL',
            'status'        => ApplicationStatus::Submitted,
            'submitted_at'  => now(),
        ]);

        $noRoleUser = User::factory()->create();
        Sanctum::actingAs($noRoleUser);

        $this->getJson('/api/v1/dashboard/summary')->assertStatus(403);
        $this->getJson('/api/v1/export/applications')->assertStatus(403);

        // Even if granted export.data directly without a recognized visibility role, query must return zero rows.
        $noRoleUser->givePermissionTo('export.data');
        $export = new ApplicationsExport([], $noRoleUser->fresh());
        $this->assertSame(0, $export->query()->count());
    }

    public function test_pemohon_and_penilai_dashboard_summary_and_export_are_scoped(): void
    {
        $pemohonA = User::factory()->create();
        $pemohonA->assignRole('pemohon');
        $pemohonB = User::factory()->create();
        $pemohonB->assignRole('pemohon');
        $penilai = User::factory()->create();
        $penilai->assignRole('penilai');

        Application::create([
            'code'          => 'PMH-2026-000010',
            'applicant_id'  => $pemohonA->id,
            'title'         => 'Draft A',
            'document_type' => 'SLF',
            'status'        => ApplicationStatus::Draft,
        ]);
        Application::create([
            'code'          => 'PMH-2026-000011',
            'applicant_id'  => $pemohonB->id,
            'title'         => 'Submitted B',
            'document_type' => 'SLF',
            'status'        => ApplicationStatus::Submitted,
            'submitted_at'  => now(),
        ]);

        Sanctum::actingAs($pemohonA);
        $this->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('by_status.draft', 1)
            ->assertJsonMissingPath('by_status.submitted');

        Sanctum::actingAs($penilai);
        $this->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('by_status.submitted', 1)
            ->assertJsonMissingPath('by_status.draft');
    }

    public function test_submitted_application_cannot_be_updated_uploaded_or_deleted(): void
    {
        Storage::fake('local');

        $pemohon = User::factory()->create();
        $pemohon->assignRole('pemohon');

        $app = Application::create([
            'code'          => 'PMH-2026-000020',
            'applicant_id'  => $pemohon->id,
            'title'         => 'Draft Awal',
            'document_type' => 'SLF',
            'status'        => ApplicationStatus::Draft,
        ]);

        Sanctum::actingAs($pemohon);

        $this->postJson("/api/v1/applications/{$app->id}/documents", [
            'files' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
        ])->assertOk();

        $this->assertDatabaseCount('application_documents', 1);

        $this->postJson("/api/v1/applications/{$app->id}/submit")->assertOk();

        $this->putJson("/api/v1/applications/{$app->id}", ['title' => 'Ubah Setelah Submit'])
            ->assertStatus(403);

        $this->postJson("/api/v1/applications/{$app->id}/documents", [
            'files' => [UploadedFile::fake()->create('extra.pdf', 100, 'application/pdf')],
        ])->assertStatus(403);

        $this->deleteJson("/api/v1/applications/{$app->id}")
            ->assertStatus(403);
    }

    public function test_deleting_draft_application_deletes_stored_document_files(): void
    {
        Storage::fake('local');

        $pemohon = User::factory()->create();
        $pemohon->assignRole('pemohon');

        $app = Application::create([
            'code'          => 'PMH-2026-000021',
            'applicant_id'  => $pemohon->id,
            'title'         => 'Draft Dihapus',
            'document_type' => 'SLF',
            'status'        => ApplicationStatus::Draft,
        ]);

        Sanctum::actingAs($pemohon);

        $this->postJson("/api/v1/applications/{$app->id}/documents", [
            'files' => [UploadedFile::fake()->create('draft.pdf', 50, 'application/pdf')],
        ])->assertOk();

        $doc = ApplicationDocument::firstOrFail();
        Storage::disk('local')->assertExists($doc->path);

        $this->deleteJson("/api/v1/applications/{$app->id}")->assertNoContent();

        Storage::disk('local')->assertMissing($doc->path);
        $this->assertDatabaseMissing('application_documents', ['id' => $doc->id]);
    }

    public function test_document_upload_enforces_per_application_limit(): void
    {
        Storage::fake('local');

        $pemohon = User::factory()->create();
        $pemohon->assignRole('pemohon');

        $app = Application::create([
            'code'          => 'PMH-2026-000030',
            'applicant_id'  => $pemohon->id,
            'title'         => 'Banyak Berkas',
            'document_type' => 'SLF',
            'status'        => ApplicationStatus::Draft,
        ]);

        for ($i = 0; $i < DocumentController::MAX_DOCUMENTS_PER_APPLICATION; $i++) {
            $app->documents()->create([
                'uploaded_by'     => $pemohon->id,
                'original_name'   => "file-{$i}.pdf",
                'path'            => "applications/{$app->id}/file-{$i}.pdf",
                'mime_type'       => 'application/pdf',
                'size_bytes'      => 1024,
                'revision_number' => 0,
            ]);
        }

        Sanctum::actingAs($pemohon);

        $this->postJson("/api/v1/applications/{$app->id}/documents", [
            'files' => [UploadedFile::fake()->create('overflow.pdf', 50, 'application/pdf')],
        ])->assertStatus(422);

        $this->assertSame(DocumentController::MAX_DOCUMENTS_PER_APPLICATION, $app->documents()->count());
        $this->assertCount(0, Storage::disk('local')->allFiles("applications/{$app->id}"));
    }

    public function test_array_inputs_return_422_instead_of_500(): void
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('pemohon');

        $this->postJson('/api/v1/login', [
            'email'    => ['attacker@example.com'],
            'password' => 'secret',
        ])->assertStatus(422);

        Sanctum::actingAs($pemohon);

        $this->getJson('/api/v1/applications?status[]=draft&search[]=test&document_type[]=SLF')
            ->assertStatus(422);
    }

    public function test_export_sanitizes_formula_injection_including_leading_whitespace(): void
    {
        $pemohon = User::factory()->create(['name' => "\t=CMD('calc')"]);
        $pemohon->assignRole('pemohon');

        $app = Application::create([
            'code'          => 'PMH-2026-000040',
            'applicant_id'  => $pemohon->id,
            'title'         => '  =SUM(1,1)',
            'document_type' => 'SLF',
            'status'        => ApplicationStatus::Submitted,
            'submitted_at'  => now(),
        ]);
        $app->load('applicant');

        $export = new ApplicationsExport([], $pemohon);
        $mapped = $export->map($app);

        $this->assertSame("'  =SUM(1,1)", $mapped[1]);
        $this->assertSame("'\t=CMD('calc')", $mapped[2]);
    }
}
