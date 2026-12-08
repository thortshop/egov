<?php

namespace Database\Seeders;

use App\Modules\Complaint\Models\Complaint;
use App\Modules\Organization\Models\Organization;
use App\Modules\Population\Models\Citizen;
use Illuminate\Database\Seeder;

class ComplaintSeeder extends Seeder
{
    public function run(): void
    {
        $citizens = Citizen::query()->orderBy('nik')->limit(2)->get();
        $organizations = Organization::query()->orderBy('name')->limit(2)->get();
        $fallbackOrganization = $organizations->firstOrFail();

        $complaints = [
            [
                'title' => 'Jalan lingkungan berlubang di ruas simulasi',
                'description' => 'Warga melaporkan beberapa lubang pada jalan lingkungan fiktif yang mengganggu perjalanan.',
                'category' => 'Infrastruktur',
                'status' => config('complaints.initial_status'),
            ],
            [
                'title' => 'Lampu penerangan umum tidak menyala',
                'description' => 'Warga melaporkan lampu penerangan umum pada kawasan simulasi yang tidak menyala.',
                'category' => 'Fasilitas Umum',
                'status' => config('complaints.statuses.in_progress'),
                'response_notes' => 'Laporan diteruskan ke unit terkait untuk pemeriksaan simulasi.',
            ],
        ];

        foreach ($complaints as $index => $attributes) {
            $citizen = $citizens->get($index) ?? $citizens->firstOrFail();
            $organization = $organizations->get($index) ?? $fallbackOrganization;

            Complaint::query()->updateOrCreate(
                [
                    'citizen_id' => $citizen->id,
                    'title' => $attributes['title'],
                ],
                [
                    ...$attributes,
                    'organization_id' => $organization->id,
                    'legal_basis' => config('complaints.legal_basis'),
                    'source_document' => config('complaints.source_document'),
                    'is_assumption' => config('complaints.is_assumption'),
                    'assumption_note' => config('complaints.assumption_note'),
                ],
            );
        }
    }
}
