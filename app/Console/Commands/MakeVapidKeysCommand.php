<?php

namespace App\Console\Commands;

use Base64Url\Base64Url;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;
use RuntimeException;
use Throwable;

class MakeVapidKeysCommand extends Command
{
    protected $signature = 'pawgress:make-vapid-keys';

    protected $description = 'Buat pasangan kunci VAPID untuk Web Push dan cetak ke konsol tanpa menulis berkas atau log';

    public function handle(): int
    {
        try {
            $keys = $this->generateKeys();
        } catch (Throwable $e) {
            $this->error('Gagal membuat kunci VAPID: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Pasangan kunci VAPID baru berhasil dibuat.');
        $this->line('Salin dan tempel baris berikut ke berkas .env (JANGAN di-commit ke Git):');
        $this->newLine();
        $this->line('VAPID_PUBLIC_KEY=' . $keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY=' . $keys['privateKey']);
        $this->line('VAPID_SUBJECT=mailto:admin@pawgress.my.id');
        $this->newLine();
        $this->comment('Catatan: Mengganti kunci VAPID di kemudian hari akan mengharuskan semua perangkat mengaktifkan ulang notifikasi.');

        return self::SUCCESS;
    }

    /**
     * Buat pasangan kunci EC P-256 lewat Minishlink\WebPush\VAPID, dengan fallback
     * eksplisit openssl.cnf pada Windows (mis. Laragon) bila OPENSSL_CONF belum disetel.
     *
     * @return array{publicKey: string, privateKey: string}
     */
    private function generateKeys(): array
    {
        try {
            return VAPID::createVapidKeys();
        } catch (Throwable $primaryError) {
            $configPath = $this->findWindowsOpenSslConfig();
            if ($configPath === null) {
                throw $primaryError;
            }

            $key = openssl_pkey_new([
                'curve_name' => 'prime256v1',
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'config' => $configPath,
            ]);

            if ($key === false) {
                throw $primaryError;
            }

            $details = openssl_pkey_get_details($key);
            if (! is_array($details) || ! isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
                throw new RuntimeException('Detail kunci EC P-256 tidak lengkap.');
            }

            $x = str_pad((string) $details['ec']['x'], 32, "\0", STR_PAD_LEFT);
            $y = str_pad((string) $details['ec']['y'], 32, "\0", STR_PAD_LEFT);
            $d = str_pad((string) $details['ec']['d'], 32, "\0", STR_PAD_LEFT);

            $keys = [
                'publicKey' => Base64Url::encode("\x04" . $x . $y),
                'privateKey' => Base64Url::encode($d),
            ];

            // Validasi silang dengan validator resmi Minishlink\WebPush\VAPID
            VAPID::validate([
                'subject' => 'mailto:admin@pawgress.my.id',
                'publicKey' => $keys['publicKey'],
                'privateKey' => $keys['privateKey'],
            ]);

            return $keys;
        }
    }

    private function findWindowsOpenSslConfig(): ?string
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            return null;
        }

        $envConf = getenv('OPENSSL_CONF');
        if (is_string($envConf) && $envConf !== '' && is_file($envConf)) {
            return $envConf;
        }

        $phpDir = dirname(PHP_BINARY);
        $candidates = [
            $phpDir . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            dirname($phpDir, 2) . DIRECTORY_SEPARATOR . 'etc' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
