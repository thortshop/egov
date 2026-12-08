<?php

namespace Database\Seeders;

use App\Modules\DataHub\Models\Dataset;
use App\Modules\Organization\Models\Organization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatasetSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            [
                'organization' => 'Dinas Sosial',
                'name' => 'Angka Kemiskinan',
                'description' => 'Dataset agregat sintetis jumlah rumah tangga miskin untuk simulasi.',
                'year' => 2025,
                'value' => 12500,
                'unit' => 'rumah tangga',
                'status' => config('data_hub.statuses.published'),
            ],
            [
                'organization' => 'Dinas Pendidikan dan Kebudayaan',
                'name' => 'Jumlah Sekolah',
                'description' => 'Dataset sintetis jumlah satuan pendidikan untuk simulasi.',
                'year' => 2026,
                'value' => 415,
                'unit' => 'sekolah',
                'status' => config('data_hub.statuses.verified'),
            ],
            [
                'organization' => 'Dinas Ketahanan Pangan dan Pertanian',
                'name' => 'Produksi Padi',
                'description' => 'Dataset sintetis produksi padi tahunan untuk simulasi.',
                'year' => 2026,
                'value' => 82000,
                'unit' => 'ton',
                'status' => config('data_hub.statuses.draft'),
            ],
        ];

        foreach ($definitions as $definition) {
            $organization = Organization::query()
                ->where('name', $definition['organization'])
                ->firstOrFail();
            $dataset = Dataset::query()->updateOrCreate(
                [
                    'organization_id' => $organization->id,
                    'name' => $definition['name'],
                ],
                [
                    'description' => $definition['description'],
                    'producer_name' => $organization->name,
                    'status' => $definition['status'],
                    'published_at' => $definition['status'] === config('data_hub.statuses.published') ? now() : null,
                    'legal_basis' => config('data_hub.legal_basis'),
                    'source_document' => config('data_hub.source_document'),
                    'is_assumption' => true,
                    'assumption_note' => config('data_hub.technical_assumption_note').' '.config('data_hub.sla.assumption_note'),
                ],
            );
            $deadlineMonth = (int) config('data_hub.sla.deadline_month');
            $dueDate = Carbon::createFromDate((int) $definition['year'], $deadlineMonth, 1)
                ->endOfMonth()
                ->toDateString();

            $dataset->records()->updateOrCreate(
                ['year' => $definition['year']],
                [
                    'value' => $definition['value'],
                    'unit' => $definition['unit'],
                    'notes' => 'Nilai sintetis untuk keperluan simulasi akademis.',
                    'due_date' => $dueDate,
                    'recorded_at' => now(),
                    'overdue' => now()->toDateString() > $dueDate,
                ],
            );
        }
    }
}
