<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $createdAvatars = [];

    protected function tearDown(): void
    {
        foreach ($this->createdAvatars as $relativePath) {
            $full = public_path($relativePath);
            if (is_file($full)) {
                @unlink($full);
            }
        }

        parent::tearDown();
    }

    public function test_profile_shows_default_avatar_and_partner_helper_returns_other_user(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Ilyasa', 'username' => 'yasaramdh']);
        $partner = User::factory()->create(['name' => 'Wangi', 'username' => 'wangiputri']);

        $this->assertSame('/assets/brand/logo-icon.svg', $owner->avatarUrl());
        $this->assertTrue($partner->is($owner->partner()));

        $this->actingAs($owner);
        $this->assertTrue($partner->is(partner()));

        $this->get('/profile')
            ->assertOk()
            ->assertSee('/assets/brand/logo-icon.svg', false);
    }

    public function test_user_can_update_name_and_unique_username(): void
    {
        $user = User::factory()->create(['name' => 'Ilyasa', 'username' => 'yasaramdh']);
        User::factory()->create(['username' => 'wangiputri']);

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => 'Ilyasa Baru',
                'username' => 'wangiputri',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('username');

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Ilyasa Ramadhany',
                'username' => 'yasa_new',
            ])
            ->assertRedirect('/profile');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Ilyasa Ramadhany',
            'username' => 'yasa_new',
        ]);
    }

    public function test_user_must_provide_current_password_to_change_password_in_profile(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('lama12345'),
        ]);

        $this->actingAs($user)
            ->from('/profile')
            ->put('/profile/password', [
                'current_password' => 'salah12345',
                'password' => 'baru12345',
                'password_confirmation' => 'baru12345',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'lama12345',
                'password' => 'baru12345',
                'password_confirmation' => 'baru12345',
            ])
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }

    public function test_avatar_upload_validates_type_and_size_and_resizes_to_256x256(): void
    {
        $user = User::factory()->create();

        // Reject non-image
        $this->actingAs($user)
            ->from('/profile')
            ->post('/profile/avatar', [
                'avatar' => UploadedFile::fake()->create('note.txt', 10, 'text/plain'),
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('avatar');

        // Reject > 2MB
        $this->actingAs($user)
            ->from('/profile')
            ->post('/profile/avatar', [
                'avatar' => UploadedFile::fake()->image('huge.png')->size(2500),
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('avatar');

        // Valid upload gets resized to 256x256 and rendered in nav
        $file = UploadedFile::fake()->image('photo.png', 600, 400);

        $this->actingAs($user)
            ->post('/profile/avatar', ['avatar' => $file])
            ->assertRedirect('/profile');

        $avatarPath = $user->fresh()->avatar_path;
        $this->assertNotNull($avatarPath);
        $this->createdAvatars[] = $avatarPath;
        $this->assertStringStartsWith('uploads/avatars/', $avatarPath);
        $this->assertFileExists(public_path($avatarPath));

        $dimensions = getimagesize(public_path($avatarPath));
        $this->assertSame(256, $dimensions[0]);
        $this->assertSame(256, $dimensions[1]);

        $this->actingAs($user->fresh())
            ->get('/')
            ->assertOk()
            ->assertSee('/' . $avatarPath, false);
    }
}
