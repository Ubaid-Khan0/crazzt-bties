<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_visit_opens_super_owner_setup(): void
    {
        $this->get('/')->assertRedirect(route('setup.create'));
        $this->get('/setup')->assertOk()->assertSee('Create Super Owner');
    }

    public function test_first_super_owner_can_be_created_only_once(): void
    {
        $response = $this->post('/setup', [
            'name' => 'System Administrator',
            'email' => 'super@example.com',
            'password' => 'Strong-password1!',
            'password_confirmation' => 'Strong-password1!',
        ]);

        $response->assertRedirect(route('super.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'super@example.com', 'role' => 'super_owner']);

        $this->post('/logout');
        $this->get('/setup')->assertRedirect(route('login'));
    }

    public function test_super_owner_can_create_owner(): void
    {
        $super = User::factory()->create(['role' => 'super_owner']);

        $this->actingAs($super)->post(route('super.owners.store'), [
            'name' => 'Shop Owner',
            'email' => 'owner@example.com',
            'password' => 'Strong-password1!',
            'password_confirmation' => 'Strong-password1!',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.com',
            'role' => 'owner',
            'created_by' => $super->id,
        ]);
    }

    public function test_owner_cannot_access_super_dashboard(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->get(route('super.dashboard'))->assertForbidden();
        $this->get(route('owner.dashboard'))->assertOk()->assertSee('Owner dashboard');
    }

    public function test_disabled_owner_cannot_sign_in(): void
    {
        User::factory()->create([
            'email' => 'disabled@example.com',
            'is_active' => false,
        ]);

        $this->post(route('login.store'), [
            'email' => 'disabled@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_repeated_failed_logins_are_rate_limited(): void
    {
        User::factory()->create(['email' => 'target@example.com']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'target@example.com',
                'password' => 'incorrect-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => 'target@example.com',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->get(route('setup.create'));

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Content-Security-Policy');
        $response->assertHeader('Permissions-Policy');
    }
}
