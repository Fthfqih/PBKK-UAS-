<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_form(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()->assertViewIs('auth.login');
    }

    public function test_guest_is_redirected_from_coordinator_dashboard(): void
    {
        $this->get(route('coordinator.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post(route('login.store'), [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'coordinator@example.test',
            'role' => 'coordinator',
            'password' => 'password',
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'coordinator@example.test',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_coordinator_is_redirected_to_coordinator_dashboard(): void
    {
        $coordinator = User::factory()->create([
            'role' => 'coordinator',
            'password' => 'password',
        ]);

        $this->post(route('login.store'), [
            'email' => $coordinator->email,
            'password' => 'password',
        ])->assertRedirect(route('coordinator.dashboard'));

        $this->assertAuthenticatedAs($coordinator);
        $this->get(route('coordinator.dashboard'))->assertOk();
    }

    public function test_assistant_is_redirected_to_assistant_dashboard(): void
    {
        $assistant = User::factory()->create([
            'role' => 'assistant',
            'password' => 'password',
        ]);

        $this->post(route('login.store'), [
            'email' => $assistant->email,
            'password' => 'password',
        ])->assertRedirect(route('assistant.dashboard'));

        $this->assertAuthenticatedAs($assistant);
        $this->get(route('assistant.dashboard'))->assertOk();
    }

    public function test_assistant_returns_to_booking_form_after_logging_in_from_guarded_page(): void
    {
        $assistant = User::factory()->create([
            'role' => 'assistant',
            'password' => 'password',
        ]);

        $this->get(route('assistant.jadwals.create'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('assistant.jadwals.create'));

        $this->post(route('login.store'), [
            'email' => $assistant->email,
            'password' => 'password',
        ])->assertRedirect(route('assistant.jadwals.create'));

        $this->get(route('assistant.jadwals.create'))->assertOk();
    }

    public function test_login_ignores_intended_url_for_another_role(): void
    {
        $coordinator = User::factory()->create([
            'role' => 'coordinator',
            'password' => 'password',
        ]);
        $assistant = User::factory()->create([
            'role' => 'assistant',
            'password' => 'password',
        ]);

        $this->withSession(['url.intended' => route('assistant.jadwals.create')])
            ->post(route('login.store'), [
                'email' => $coordinator->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('coordinator.dashboard'));

        $this->post(route('logout'));

        $this->withSession(['url.intended' => route('coordinator.dashboard')])
            ->post(route('login.store'), [
                'email' => $assistant->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('assistant.dashboard'));
    }

    public function test_each_role_is_redirected_to_its_dashboard_after_login(): void
    {
        $users = [
            [
                'role' => 'coordinator',
                'dashboard' => 'coordinator.dashboard',
            ],
            [
                'role' => 'assistant',
                'dashboard' => 'assistant.dashboard',
            ],
        ];

        foreach ($users as $userData) {
            $user = User::factory()->create([
                'role' => $userData['role'],
                'password' => 'password',
            ]);

            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route($userData['dashboard']));

            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'))->assertRedirect(route('login'));
        }
    }

    public function test_coordinator_cannot_access_assistant_dashboard(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->get(route('assistant.dashboard'))
            ->assertForbidden();
    }

    public function test_assistant_cannot_access_coordinator_dashboard(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);

        $this->actingAs($assistant)
            ->get(route('coordinator.dashboard'))
            ->assertForbidden();
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);

        $this->actingAs($assistant)
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Anda berhasil logout.');

        $this->assertGuest();
        $this->get(route('assistant.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_logged_out_user_is_redirected_to_login_from_coordinator_dashboard(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->get(route('coordinator.dashboard'))
            ->assertRedirect('/login')
            ->assertSessionHas('url.intended', route('coordinator.dashboard'));
    }
}
