<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_warga_cannot_access_admin_routes(): void
    {
        $this->actingAs($this->createWargaUser())
            ->get('/admin/applications')
            ->assertForbidden();
    }

    public function test_warga_cannot_access_simulator_routes(): void
    {
        $this->actingAs($this->createWargaUser())
            ->post('/simulator/time-travel', ['hours' => 1])
            ->assertForbidden();
    }

    public function test_petugas_can_access_admin_routes(): void
    {
        $this->seed(PositionSeeder::class);

        $petugas = $this->createPetugasUser();

        $this->actingAs($petugas)
            ->get('/admin/applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.name', $petugas->name)
                ->where('auth.user.position_title', 'Kepala Dinas')
                ->where('auth.user.is_petugas', true)
            );
    }

    public function test_guest_must_log_in_before_applying_or_accessing_admin_routes(): void
    {
        $this->get('/applications/create')->assertRedirect('/login');
        $this->post('/applications')->assertRedirect('/login');
        $this->get('/admin/applications')->assertRedirect('/login');
    }

    public function test_login_authenticates_user_and_shares_user_details(): void
    {
        $user = User::factory()->create([
            'email' => 'warga-login@egov.test',
            'password' => 'secret-password',
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.name', $user->name)
                ->where('auth.user.position_title', null)
                ->where('auth.user.is_petugas', false)
            );
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $this->from('/login')->post('/login', [
            'email' => 'warga@egov.test',
            'password' => 'incorrect',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $this->actingAs($this->createWargaUser())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_user_seeder_creates_warga_and_petugas_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $warga = User::query()->where('email', 'warga@egov.test')->firstOrFail();
        $petugas = User::query()->where('email', 'petugas@egov.test')->firstOrFail();

        $this->assertNull($warga->position_id);
        $this->assertSame('3201010000000001', $warga->nik);
        $this->assertSame('Kepala Dinas', $petugas->position->title);
        $this->assertTrue(Hash::check('password', $petugas->password));
    }
}
