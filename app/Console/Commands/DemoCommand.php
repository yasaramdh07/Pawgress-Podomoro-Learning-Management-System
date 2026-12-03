<?php

namespace App\Console\Commands;

use Database\Seeders\DemoDataSeeder;
use Illuminate\Console\Command;

class DemoCommand extends Command
{
    protected $signature = 'pawgress:demo {--fresh : Reset seluruh database sebelum mengisi data demo (hanya non-production)}';

    protected $description = 'Isi data demo portofolio untuk dua akun contoh (dilarang di production)';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Perintah pawgress:demo dilarang dijalankan di environment production.');

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            $this->call('migrate:fresh', ['--force' => true]);
        }

        $seeder = app(DemoDataSeeder::class);
        $seeder->setCommand($this);
        $seeder->run();

        return self::SUCCESS;
    }
}
