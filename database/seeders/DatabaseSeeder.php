<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    private const WEAK_PASSWORDS = [
        'password',
        'password123',
        '12345678',
        '123456789',
        '1234567890',
        '0000000000',
        'qwerty1234',
        'qwertyuiop',
        'admin12345',
        'letmein123',
        'welcome123',
        'pawgress123',
        'changeme123',
    ];

    public function run(): void
    {
        $accounts = [
            [
                'role' => 'owner',
                'username' => config('pawgress.seed.owner.username'),
                'name' => config('pawgress.seed.owner.name') ?: 'Owner',
                'password' => config('pawgress.seed.owner.password'),
                'is_owner' => true,
            ],
            [
                'role' => 'partner',
                'username' => config('pawgress.seed.partner.username'),
                'name' => config('pawgress.seed.partner.name') ?: 'Pasangan',
                'password' => config('pawgress.seed.partner.password'),
                'is_owner' => false,
            ],
        ];

        $isProduction = app()->isProduction();

        foreach ($accounts as $account) {
            $username = trim((string) $account['username']);
            $password = (string) $account['password'];

            if ($username === '' || $password === '') {
                if ($isProduction) {
                    throw new RuntimeException(
                        "Seeder gagal di production: variabel SEED_* untuk {$account['role']} wajib diisi di .env."
                    );
                }

                $this->command?->warn("SEED_* untuk {$account['role']} kosong di .env; pembuatan akun dilewati.");
                continue;
            }

            if ($isProduction) {
                $this->assertStrongProductionPassword($password, $username, $account['role']);
            }

            User::query()->firstOrCreate(
                ['username' => $username],
                [
                    'name' => trim((string) $account['name']),
                    'password' => Hash::make($password),
                    'is_owner' => $account['is_owner'],
                    'must_change_password' => true,
                ]
            );
        }
    }

    private function assertStrongProductionPassword(string $password, string $username, string $role): void
    {
        if (mb_strlen($password) < 10) {
            throw new RuntimeException(
                "Seeder gagal di production: password {$role} minimal 10 karakter."
            );
        }

        $lower = mb_strtolower(trim($password));
        if (in_array($lower, self::WEAK_PASSWORDS, true) || $lower === mb_strtolower($username)) {
            throw new RuntimeException(
                "Seeder gagal di production: password {$role} terlalu lemah atau umum. Gunakan password yang kuat di .env."
            );
        }
    }
}
