<?php

namespace Database\Seeders;

use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\Population\Models\Citizen;
use Illuminate\Database\Seeder;

class MarriageSeeder extends Seeder
{
    public function run(): void
    {
        $citizens = Citizen::query()->orderBy('nik')->limit(2)->get();

        $applications = [
            [
                'groom_name' => 'Budi Santoso (Fiktif)',
                'bride_name' => 'Dewi Anggraini (Fiktif)',
                'dowry_amount' => 1500000,
                'status' => config('marriages.initial_status'),
                'wedding_date' => null,
            ],
            [
                'groom_name' => 'Andi Wijaya (Fiktif)',
                'bride_name' => 'Siti Aminah (Fiktif)',
                'dowry_amount' => 2000000,
                'status' => config('marriages.statuses.completed'),
                'wedding_date' => now()->addWeeks(2)->toDateString(),
                'documents_verified_at' => now(),
            ],
        ];

        foreach ($applications as $index => $attributes) {
            $citizen = $citizens->get($index) ?? $citizens->firstOrFail();

            MarriageApplication::query()->updateOrCreate(
                [
                    'citizen_id' => $citizen->id,
                    'groom_name' => $attributes['groom_name'],
                    'bride_name' => $attributes['bride_name'],
                ],
                [
                    ...$attributes,
                    'legal_basis' => config('marriages.legal_basis'),
                    'source_document' => config('marriages.source_document'),
                    'is_assumption' => config('marriages.is_assumption'),
                    'assumption_note' => config('marriages.assumption_note'),
                ],
            );
        }
    }
}
