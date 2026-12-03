<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_owner_and_partner_with_must_change_password_in_local(): void
    {
        config([
            'pawgress.seed.owner' => [
                'username' => 'yasaramdh',
                'name' => 'Ilyasa',
                'password' => 'lokal123',
            ],
            'pawgress.seed.partner' => [
                'username' => 'wangiputri',
                'name' => 'Wangi',
                'password' => 'lokal456',
            ],
        ]);

        $this->seed(DatabaseSeeder::class);

        $owner = User::where('username', 'yasaramdh')->first();
        $partner = User::where('username', 'wangiputri')->first();

        $this->assertNotNull($owner);
        $this->assertTrue($owner->is_owner);
        $this->assertTrue($owner->must_change_password);
        $this->assertTrue(Hash::check('lokal123', $owner->password));

        $this->assertNotNull($partner);
        $this->assertFalse($partner->is_owner);
        $this->assertTrue($partner->must_change_password);
        $this->assertTrue(Hash::check('lokal456', $partner->password));
    }

    public function test_seeder_rejects_weak_or_short_password_in_production(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            config([
                'pawgress.seed.owner' => [
                    'username' => 'yasaramdh',
                    'name' => 'Ilyasa',
                    'password' => 'short',
                ],
                'pawgress.seed.partner' => [
                    'username' => 'wangiputri',
                    'name' => 'Wangi',
                    'password' => 'StrongPass987!',
                ],
            ]);

            $this->expectException(RuntimeException::class);
            (new DatabaseSeeder())->run();
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_seeder_rejects_common_weak_password_in_production(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            config([
                'pawgress.seed.owner' => [
                    'username' => 'yasaramdh',
                    'name' => 'Ilyasa',
                    'password' => 'password123',
                ],
                'pawgress.seed.partner' => [
                    'username' => 'wangiputri',
                    'name' => 'Wangi',
                    'password' => 'StrongPass987!',
                ],
            ]);

            $this->expectException(RuntimeException::class);
            (new DatabaseSeeder())->run();
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
