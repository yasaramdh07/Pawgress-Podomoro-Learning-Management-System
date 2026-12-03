<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_redirects_guests_and_renders_home_when_authenticated(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertStatus(200);
    }
}
