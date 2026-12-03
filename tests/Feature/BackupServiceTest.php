<?php

namespace Tests\Feature;

use App\Services\BackupService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class BackupServiceTest extends TestCase
{
    /** @var array<int, string> */
    private array $tempDirs = [];

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::purge('sqlite');

        foreach ($this->tempDirs as $dir) {
            foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($dir);
        }

        parent::tearDown();
    }

    public function test_backup_checkpoints_wal_copies_file_and_keeps_latest_five(): void
    {
        $dir = storage_path('framework/testing/real_backup_' . uniqid());
        $this->tempDirs[] = $dir;
        mkdir($dir, 0755, true);

        $realDb = $dir . DIRECTORY_SEPARATOR . 'source.sqlite';
        $pdo = new PDO('sqlite:' . $realDb);
        $pdo->exec('PRAGMA journal_mode = WAL; CREATE TABLE sample (id INTEGER PRIMARY KEY); INSERT INTO sample VALUES (42);');
        $pdo = null;

        $originalDb = config('database.connections.sqlite.database');
        config(['database.connections.sqlite.database' => $realDb]);
        DB::purge('sqlite');

        try {
            $service = app(BackupService::class);

            for ($i = 1; $i <= 7; $i++) {
                Carbon::setTestNow(Carbon::create(2026, 12, 3, 10, 0, $i, 'Asia/Jakarta'));
                $path = $service->createBackup($dir);
                $this->assertFileExists($path);
                $this->assertGreaterThan(0, filesize($path));
            }

            $files = glob($dir . DIRECTORY_SEPARATOR . 'pawgress-*.sqlite') ?: [];
            sort($files);
            $this->assertCount(5, $files);
            $this->assertStringEndsWith('pawgress-20261203-100003.sqlite', $files[0]);
            $this->assertStringEndsWith('pawgress-20261203-100007.sqlite', $files[4]);

            // Verify copied SQLite file actually contains the checkpointed row
            $verify = new PDO('sqlite:' . $files[4]);
            $value = $verify->query('SELECT id FROM sample')->fetchColumn();
            $verify = null;
            $this->assertSame(42, (int) $value);
        } finally {
            config(['database.connections.sqlite.database' => $originalDb]);
            DB::purge('sqlite');
        }
    }
}
