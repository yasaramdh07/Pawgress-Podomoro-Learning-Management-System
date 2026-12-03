<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_and_registration_routes_do_not_exist(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('data-px-password-toggle', false)
            ->assertSee('Tampilkan password')
            ->assertSee('/assets/brand/logo-pawgress.svg', false);

        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_user_can_login_with_username_and_remember_me_and_logout(): void
    {
        $user = User::factory()->create([
            'username' => 'yasaramdh',
            'password' => Hash::make('rahasia123'),
            'must_change_password' => false,
        ]);

        $response = $this->post('/login', [
            'username' => 'yasaramdh',
            'password' => 'rahasia123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_failed_login_returns_generic_error_and_throttles_after_five_attempts(): void
    {
        User::factory()->create([
            'username' => 'yasaramdh',
            'password' => Hash::make('rahasia123'),
        ]);

        RateLimiter::clear('yasaramdh|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $response = $this->from('/login')->post('/login', [
                'username' => 'yasaramdh',
                'password' => 'salah-terus',
            ]);

            $response->assertRedirect('/login');
            $response->assertSessionHasErrors([
                'username' => 'Username atau password salah.',
            ]);
            $this->assertGuest();
        }

        // 6th attempt is throttled even with correct password
        $throttled = $this->from('/login')->post('/login', [
            'username' => 'yasaramdh',
            'password' => 'rahasia123',
        ]);

        $throttled->assertRedirect('/login');
        $throttled->assertSessionHasErrors('username');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan login',
            session('errors')->first('username')
        );
        $this->assertGuest();
    }

    public function test_user_with_must_change_password_is_redirected_until_password_updated(): void
    {
        $user = User::factory()->mustChangePassword()->create([
            'username' => 'wangiputri',
            'password' => Hash::make('awal12345'),
        ]);

        $this->post('/login', [
            'username' => 'wangiputri',
            'password' => 'awal12345',
        ])->assertRedirect(route('password.force'));

        $this->actingAs($user)->get('/')->assertRedirect(route('password.force'));
        $this->actingAs($user)->get('/tasks')->assertRedirect(route('password.force'));
        $this->actingAs($user)->get('/profile')->assertRedirect(route('password.force'));

        $this->actingAs($user)->get('/change-password')
            ->assertOk()
            ->assertSee('Ganti password dulu ya sebelum mulai.');

        $this->actingAs($user)->post('/change-password', [
            'password' => 'passwordbaru99',
            'password_confirmation' => 'passwordbaru99',
        ])->assertRedirect(route('home'));

        $fresh = $user->fresh();
        $this->assertFalse($fresh->must_change_password);
        $this->assertTrue(Hash::check('passwordbaru99', $fresh->password));

        $this->actingAs($fresh)->get('/')->assertOk();
    }
}
