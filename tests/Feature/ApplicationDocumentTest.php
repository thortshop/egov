<?php

namespace Tests\Feature;

use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\ServiceRequirement;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApplicationDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_warga_can_upload_a_requirement_document_during_submission(): void
    {
        Storage::fake('public');
        $this->seedApplicationData();
        $this->actingAs($this->createWargaUser());

        [$service, $requirement] = $this->serviceAndRequirement();
        $file = UploadedFile::fake()->create('surat-usaha.pdf', 100, 'application/pdf');

        $response = $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Budi Santoso (Fiktif)',
            'documents' => [$requirement->id => $file],
        ]);

        $response->assertRedirect('/applications/create');
        $application = Application::query()->where('applicant_name', 'Budi Santoso (Fiktif)')->firstOrFail();
        $document = DB::table('application_documents')
            ->where('application_id', $application->id)
            ->where('service_requirement_id', $requirement->id)
            ->first();

        $this->assertNotNull($document);
        $this->assertFalse((bool) $document->is_verified);
        Storage::disk('public')->assertExists($document->file_path);
    }

    public function test_submission_rejects_unsupported_document_types(): void
    {
        Storage::fake('public');
        $this->seedApplicationData();
        $this->actingAs($this->createWargaUser());

        [$service, $requirement] = $this->serviceAndRequirement();
        $response = $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Rina Kartika (Fiktif)',
            'documents' => [$requirement->id => UploadedFile::fake()->create('catatan.txt', 10, 'text/plain')],
        ]);

        $response->assertSessionHasErrors(["documents.{$requirement->id}"]);
        $this->assertDatabaseCount('applications', 0);
        $this->assertDatabaseCount('application_documents', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_submission_rejects_documents_larger_than_two_megabytes(): void
    {
        Storage::fake('public');
        $this->seedApplicationData();
        $this->actingAs($this->createWargaUser());

        [$service, $requirement] = $this->serviceAndRequirement();
        $response = $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Dedi Pratama (Fiktif)',
            'documents' => [$requirement->id => UploadedFile::fake()->create('surat-usaha.pdf', 2049, 'application/pdf')],
        ]);

        $response->assertSessionHasErrors(["documents.{$requirement->id}"]);
        $this->assertDatabaseCount('applications', 0);
        $this->assertDatabaseCount('application_documents', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_officer_can_verify_a_document_and_the_action_is_audited(): void
    {
        Storage::fake('public');
        $this->seedApplicationData();
        $this->actingAs($this->createWargaUser());
        [$service, $requirement] = $this->serviceAndRequirement();

        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Siti Aminah (Fiktif)',
            'documents' => [$requirement->id => UploadedFile::fake()->create('surat-usaha.pdf', 100, 'application/pdf')],
        ]);

        $documentId = DB::table('application_documents')->value('id');
        $petugas = $this->createPetugasUser();
        $response = $this->actingAs($petugas)
            ->post("/admin/documents/{$documentId}/verify");

        $response->assertRedirect('/admin/applications');
        $this->post("/admin/documents/{$documentId}/verify")->assertRedirect('/admin/applications');
        $this->assertDatabaseHas('application_documents', [
            'id' => $documentId,
            'is_verified' => true,
        ]);
        $this->assertDatabaseHas('application_logs', [
            'action' => 'document_verified',
            'notes' => "Berkas persyaratan terverifikasi: {$requirement->name}.",
        ]);
        $this->assertDatabaseCount('application_logs', 2);
    }

    public function test_warga_cannot_verify_documents(): void
    {
        Storage::fake('public');
        $this->seedApplicationData();
        $this->actingAs($this->createWargaUser());
        [$service, $requirement] = $this->serviceAndRequirement();

        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Andi Wijaya (Fiktif)',
            'documents' => [$requirement->id => UploadedFile::fake()->create('surat-usaha.pdf', 100, 'application/pdf')],
        ]);

        $documentId = DB::table('application_documents')->value('id');
        $this->post("/admin/documents/{$documentId}/verify")->assertForbidden();
        $this->assertDatabaseHas('application_documents', [
            'id' => $documentId,
            'is_verified' => false,
        ]);
    }

    public function test_officer_application_list_includes_uploaded_documents_for_preview(): void
    {
        Storage::fake('public');
        $this->seedApplicationData();
        $this->actingAs($this->createWargaUser());
        [$service, $requirement] = $this->serviceAndRequirement();

        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Maya Putri (Fiktif)',
            'documents' => [$requirement->id => UploadedFile::fake()->image('ktp.png')],
        ]);

        $this->actingAs($this->createPetugasUser())
            ->get('/admin/applications')
            ->assertInertia(fn (Assert $page) => $page
                ->has('applications.0.documents', 1)
                ->where('applications.0.documents.0.requirement_name', $requirement->name)
                ->where('applications.0.documents.0.is_image', true)
                ->where('applications.0.documents.0.is_verified', false)
            );
    }

    private function seedApplicationData(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);
    }

    /**
     * @return array{Service, ServiceRequirement}
     */
    private function serviceAndRequirement(): array
    {
        $service = Service::query()->where('name', 'Izin Usaha Mikro')->firstOrFail();

        return [$service, $service->requirements()->orderBy('name')->firstOrFail()];
    }
}
