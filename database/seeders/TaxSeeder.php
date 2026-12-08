<?php

namespace Database\Seeders;

use App\Modules\Population\Models\Citizen;
use App\Modules\Tax\Models\TaxBill;
use App\Modules\Tax\Models\TaxObject;
use Illuminate\Database\Seeder;

class TaxSeeder extends Seeder
{
    public function run(): void
    {
        $objects = [
            [
                'nik' => '3201010000000001',
                'land_area' => 120,
                'building_area' => 72,
                'njop_value' => 180000000,
                'amount' => 150000,
                'status' => config('tax.statuses.unpaid'),
            ],
            [
                'nik' => '3201010000000002',
                'land_area' => 160,
                'building_area' => 96,
                'njop_value' => 240000000,
                'amount' => 225000,
                'status' => config('tax.statuses.paid'),
            ],
            [
                'nik' => '3201010000000003',
                'land_area' => 200,
                'building_area' => 120,
                'njop_value' => 300000000,
                'amount' => 300000,
                'status' => config('tax.statuses.unpaid'),
            ],
        ];

        foreach ($objects as $attributes) {
            $citizen = Citizen::query()
                ->where('nik', $attributes['nik'])
                ->firstOrFail();

            $object = TaxObject::query()->updateOrCreate(
                ['citizen_id' => $citizen->id],
                [
                    'address' => $citizen->address,
                    'land_area' => $attributes['land_area'],
                    'building_area' => $attributes['building_area'],
                    'njop_value' => $attributes['njop_value'],
                    'is_assumption' => true,
                    'assumption_note' => config('tax.object_assumption_note'),
                ],
            );

            TaxBill::query()->updateOrCreate(
                [
                    'tax_object_id' => $object->id,
                    'due_date' => '2026-12-31',
                ],
                [
                    'amount' => $attributes['amount'],
                    'status' => $attributes['status'],
                    'paid_at' => $attributes['status'] === config('tax.statuses.paid') ? now() : null,
                    'legal_basis' => config('tax.legal_basis'),
                    'source_document' => config('tax.source_document'),
                    'is_assumption' => true,
                    'assumption_note' => config('tax.bill_assumption_note').' '.config('tax.status_assumption_note'),
                ],
            );
        }
    }
}
