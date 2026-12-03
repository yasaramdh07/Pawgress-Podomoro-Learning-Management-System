<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class MakePinHashCommand extends Command
{
    protected $signature = 'pawgress:make-pin-hash';

    protected $description = 'Buat hash bcrypt untuk PIN factory reset tanpa menampilkannya ke layar atau log';

    public function handle(): int
    {
        $pin = (string) $this->secret('Masukkan PIN factory reset (minimal 6 karakter)');
        if (mb_strlen($pin) < 6) {
            $this->error('PIN minimal 6 karakter.');

            return self::FAILURE;
        }

        $confirm = (string) $this->secret('Ulangi PIN factory reset');
        if (! hash_equals($pin, $confirm)) {
            $this->error('Konfirmasi PIN tidak cocok.');

            return self::FAILURE;
        }

        $hash = Hash::make($pin);

        $this->newLine();
        $this->info('Tempel baris berikut ke file .env:');
        $this->line("FACTORY_RESET_PIN_HASH='{$hash}'");

        return self::SUCCESS;
    }
}
