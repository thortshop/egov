<?php

namespace Tests\Feature;

use App\Modules\Organization\Enums\EchelonLevel;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\Position;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PositionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_position_seeder_populates_echelon_positions_from_pasal_11(): void
    {
        $this->seed(PositionSeeder::class);

        $this->assertDatabaseCount('positions', 33);
        $this->assertSame(1, Position::where('echelon', EchelonLevel::II_A->value)->count());
        $this->assertSame(8, Position::where('echelon', EchelonLevel::II_B->value)->count());
        $this->assertSame(8, Position::where('echelon', EchelonLevel::III_A->value)->count());
        $this->assertSame(5, Position::where('echelon', EchelonLevel::III_B->value)->count());
        $this->assertSame(6, Position::where('echelon', EchelonLevel::IV_A->value)->count());
        $this->assertSame(5, Position::where('echelon', EchelonLevel::IV_B->value)->count());

        $sekda = Position::where('title', 'Sekretaris Daerah')->first();
        $this->assertNotNull($sekda);
        $this->assertTrue(Str::isUuid($sekda->id));
        $this->assertSame(EchelonLevel::II_A, $sekda->echelon);
        $this->assertSame('Perda No. 6 Tahun 2024 Pasal 11', $sekda->legal_basis);
        $this->assertSame('Peraturan Daerah Kabupaten Kuningan Nomor 6 Tahun 2024', $sekda->source_document);
        $this->assertFalse($sekda->is_assumption);
    }

    public function test_position_can_belong_to_an_organization(): void
    {
        $this->seed(OrganizationSeeder::class);
        $setda = Organization::where('name', 'Sekretariat Daerah')->firstOrFail();

        $position = Position::create([
            'organization_id' => $setda->id,
            'title' => 'Sekretaris Daerah Kabupaten Kuningan',
            'echelon' => EchelonLevel::II_A,
            'legal_basis' => 'Perda No. 6 Tahun 2024 Pasal 11',
            'source_document' => 'Peraturan Daerah Kabupaten Kuningan Nomor 6 Tahun 2024',
            'is_assumption' => false,
        ]);

        $this->assertTrue($position->organization->is($setda));
        $this->assertTrue($setda->positions->contains($position));
    }
}
