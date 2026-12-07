<?php

namespace Tests;

use App\Models\User;
use App\Modules\Organization\Enums\EchelonLevel;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\Position;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function createWargaUser(array $attributes = []): User
    {
        return User::factory()->create([...$attributes, 'position_id' => null]);
    }

    protected function createPetugasUser(array $attributes = []): User
    {
        $organization = Organization::query()
            ->where('name', 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu')
            ->first();

        $position = $organization === null
            ? Position::query()
                ->where('title', 'Kepala Dinas')
                ->whereNull('organization_id')
                ->firstOrFail()
            : Position::query()->firstOrCreate(
                [
                    'title' => 'Kepala Dinas',
                    'organization_id' => $organization->id,
                    'echelon' => EchelonLevel::II_B,
                ],
                [
                    'legal_basis' => 'Perda No. 6 Tahun 2024 Pasal 11',
                    'source_document' => 'Peraturan Daerah Kabupaten Kuningan Nomor 6 Tahun 2024',
                    'is_assumption' => false,
                ],
            );

        return User::factory()->create([
            ...$attributes,
            'position_id' => $position->id,
        ]);
    }
}
