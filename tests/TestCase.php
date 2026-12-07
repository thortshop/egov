<?php

namespace Tests;

use App\Models\User;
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
        $position = Position::query()
            ->where('title', 'Kepala Dinas')
            ->firstOrFail();

        return User::factory()->create([
            ...$attributes,
            'position_id' => $position->id,
        ]);
    }
}
