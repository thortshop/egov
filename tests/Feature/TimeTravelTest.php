<?php

namespace Tests\Feature;

use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TimeTravelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PositionSeeder::class);
        $this->actingAs($this->createPetugasUser());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_time_travel_endpoint_advances_simulation_date_by_days_and_hours(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));

        $response = $this->post('/simulator/time-travel', [
            'days' => 1,
            'hours' => 2,
        ]);

        $response->assertRedirect();
        $this->assertSame(
            '2026-12-08 10:00:00',
            Carbon::parse((string) session('simulation_date'))->format('Y-m-d H:i:s')
        );

        $this->post('/simulator/time-travel', [
            'hours' => 5,
        ])->assertRedirect();

        $this->assertSame(
            '2026-12-08 15:00:00',
            Carbon::parse((string) session('simulation_date'))->format('Y-m-d H:i:s')
        );
    }

    public function test_time_travel_endpoint_can_reset_simulation_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));

        $this->post('/simulator/time-travel', ['days' => 3]);
        $this->assertTrue(session()->has('simulation_date'));

        $this->post('/simulator/time-travel', ['reset' => true])->assertRedirect();
        $this->assertFalse(session()->has('simulation_date'));
    }

    public function test_time_travel_validates_negative_offsets(): void
    {
        $response = $this->post('/simulator/time-travel', [
            'days' => -1,
        ]);

        $response->assertSessionHasErrors(['days']);
    }

    public function test_inertia_shares_active_simulation_date_prop(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));

        $this->post('/simulator/time-travel', ['days' => 2]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->where('simulationDate.formatted', '2026-12-09 08:00')
            ->where('simulationDate.is_simulated', true)
        );
    }
}
