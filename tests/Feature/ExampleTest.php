<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_is_redirected_to_login_and_can_view_auth_pages(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Write structured notes. See how every idea connects.')
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false);

        $this->get('/login')->assertStatus(200)->assertSee('Sign in to your vault');
        $this->get('/register')->assertStatus(200)->assertSee('Create your workspace');

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('workspace'));
    }

    public function test_demo_login_is_hidden_and_blocked_when_disabled(): void
    {
        config(['app.demo_login_enabled' => false]);

        $this->get('/login')
            ->assertStatus(200)
            ->assertDontSee('Sign in as Demo User');

        $this->post(route('login.demo'))
            ->assertNotFound();

        $this->assertGuest();
    }

    public function test_demo_login_button_signs_in_demo_user_and_loads_workspace(): void
    {
        config(['app.demo_login_enabled' => true]);

        User::factory()->create([
            'name' => 'Airel Demo',
            'email' => 'demo@airel.test',
        ]);

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Sign in as Demo User');

        $this->post(route('login.demo'))
            ->assertRedirect(route('workspace'));

        $this->assertAuthenticated();
        $this->get(route('workspace'))
            ->assertStatus(200)
            ->assertSee('Airel')
            ->assertSee('You are offline. Edits will not save until you reconnect.');
    }

    public function test_missing_routes_render_branded_404_page(): void
    {
        $this->get('/this-route-does-not-exist-404')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Back to Airel');
    }
}
