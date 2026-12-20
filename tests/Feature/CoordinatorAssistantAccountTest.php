<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoordinatorAssistantAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_can_create_an_assistant_account(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->post(route('coordinator.assistants.store'), [
                'name' => 'Ayu Asisten',
                'email' => 'ayu@example.test',
                'password' => 'praktikum123',
                'password_confirmation' => 'praktikum123',
                'role' => 'coordinator',
            ])
            ->assertRedirect(route('coordinator.assistants.create'))
            ->assertSessionHas('status', 'Akun asisten berhasil dibuat.');

        $assistant = User::query()->where('email', 'ayu@example.test')->firstOrFail();

        $this->assertSame('assistant', $assistant->role);
        $this->assertSame('approved', $assistant->approval_status);
        $this->assertTrue(Hash::check('praktikum123', $assistant->password));
    }

    public function test_coordinator_can_view_the_assistant_account_form(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->get(route('coordinator.assistants.create'))
            ->assertOk()
            ->assertViewIs('coordinator.assistants.create');
    }

    public function test_assistant_cannot_view_or_create_assistant_accounts(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);

        $this->actingAs($assistant)
            ->get(route('coordinator.assistants.create'))
            ->assertForbidden();

        $this->post(route('coordinator.assistants.store'), [
            'name' => 'Asisten Baru',
            'email' => 'baru@example.test',
            'password' => 'praktikum123',
            'password_confirmation' => 'praktikum123',
        ])->assertForbidden();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_duplicate_email_and_mismatched_password_are_rejected(): void
    {
        $coordinator = User::factory()->create([
            'role' => 'coordinator',
            'email' => 'koordinator@example.test',
        ]);

        $this->actingAs($coordinator)
            ->from(route('coordinator.assistants.create'))
            ->post(route('coordinator.assistants.store'), [
                'name' => 'Asisten Baru',
                'email' => 'koordinator@example.test',
                'password' => 'praktikum123',
                'password_confirmation' => 'tidak-sama',
            ])
            ->assertRedirect(route('coordinator.assistants.create'))
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 1);
    }
}
