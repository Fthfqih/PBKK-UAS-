<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AssistantRegistrationApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_assistant_registration_from_login(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('register'));

        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('auth.register');
    }

    public function test_registration_creates_pending_assistant_and_pending_account_cannot_log_in(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Asisten Baru',
            'email' => 'asisten@example.test',
            'password' => 'praktikum123',
            'password_confirmation' => 'praktikum123',
            'role' => 'coordinator',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Pendaftaran berhasil. Akun dapat digunakan setelah disetujui Koordinator.');

        $assistant = User::query()->where('email', 'asisten@example.test')->firstOrFail();

        $this->assertSame('assistant', $assistant->role);
        $this->assertSame('pending', $assistant->approval_status);
        $this->assertTrue(Hash::check('praktikum123', $assistant->password));

        $this->post(route('login.store'), [
            'email' => $assistant->email,
            'password' => 'praktikum123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_coordinator_can_approve_registration_and_assistant_can_then_log_in(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $assistant = User::factory()->create([
            'role' => 'assistant',
            'approval_status' => 'pending',
            'email' => 'pending@example.test',
            'password' => 'praktikum123',
        ]);

        $this->actingAs($coordinator)
            ->get(route('coordinator.assistants.index'))
            ->assertOk()
            ->assertSee($assistant->email);

        $this->patch(route('coordinator.assistants.approve', $assistant))
            ->assertRedirect(route('coordinator.assistants.index'))
            ->assertSessionHas('status', 'Akun asisten berhasil disetujui.');

        $this->assertDatabaseHas('users', [
            'id' => $assistant->id,
            'approval_status' => 'approved',
        ]);

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => $assistant->email,
            'password' => 'praktikum123',
        ])->assertRedirect(route('assistant.dashboard'));

        $this->assertAuthenticatedAs($assistant);
    }

    public function test_assistant_cannot_view_or_approve_registrations(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $pendingAssistant = User::factory()->create([
            'role' => 'assistant',
            'approval_status' => 'pending',
        ]);

        $this->actingAs($assistant)
            ->get(route('coordinator.assistants.index'))
            ->assertForbidden();

        $this->patch(route('coordinator.assistants.approve', $pendingAssistant))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $pendingAssistant->id,
            'approval_status' => 'pending',
        ]);
    }

    public function test_registration_rejects_duplicate_email_and_unconfirmed_password(): void
    {
        User::factory()->create(['email' => 'existing@example.test']);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Asisten Baru',
                'email' => 'existing@example.test',
                'password' => 'praktikum123',
                'password_confirmation' => 'tidak-sama',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 1);
    }
}
