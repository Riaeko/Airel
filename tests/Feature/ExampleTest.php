<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_is_redirected_to_login_and_can_view_auth_pages(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/login')->assertStatus(200)->assertSee('Sign in as Demo User');
        $this->get('/register')->assertStatus(200)->assertSee('Create your workspace');
    }

    public function test_demo_login_button_signs_in_demo_user_and_loads_workspace(): void
    {
        User::factory()->create([
            'name' => 'Airel Demo',
            'email' => 'demo@airel.test',
        ]);

        $this->post(route('login.demo'))
            ->assertRedirect(route('workspace'));

        $this->assertAuthenticated();
        $this->get(route('workspace'))->assertStatus(200)->assertSee('Airel');
    }
}
