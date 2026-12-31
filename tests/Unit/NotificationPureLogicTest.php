<?php

namespace Tests\Unit;

use App\Services\Notifications\NotificationTextBuilder;
use App\Services\Notifications\PushEndpointValidator;
use App\Services\Notifications\QuietHours;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class NotificationPureLogicTest extends TestCase
{
    public function test_quiet_hours_same_day_range_and_exact_boundaries(): void
    {
        // Rentang biasa 13:00 - 15:00 WIB
        $this->assertFalse(QuietHours::isQuiet('2026-12-31 12:59:59', '13:00', '15:00', 'Asia/Jakarta'));
        $this->assertTrue(QuietHours::isQuiet('2026-12-31 13:00:00', '13:00', '15:00', 'Asia/Jakarta'));
        $this->assertTrue(QuietHours::isQuiet('2026-12-31 14:30:00', '13:00', '15:00', 'Asia/Jakarta'));
        $this->assertFalse(QuietHours::isQuiet('2026-12-31 15:00:00', '13:00', '15:00', 'Asia/Jakarta'));
        $this->assertFalse(QuietHours::isQuiet('2026-12-31 15:00:01', '13:00', '15:00', 'Asia/Jakarta'));
    }

    public function test_quiet_hours_overnight_range_utc_conversion_and_disabled_flag(): void
    {
        // Rentang melewati tengah malam 22:00 - 06:00 WIB
        // 14:59:59 UTC = 21:59:59 WIB (belum tenang)
        $beforeStartUtc = CarbonImmutable::parse('2026-12-31 14:59:59', 'UTC');
        $this->assertFalse(QuietHours::isQuiet($beforeStartUtc, '22:00', '06:00', 'Asia/Jakarta'));

        // 15:00:00 UTC = 22:00:00 WIB (tepat mulai -> tenang)
        $exactStartUtc = CarbonImmutable::parse('2026-12-31 15:00:00', 'UTC');
        $this->assertTrue(QuietHours::isQuiet($exactStartUtc, '22:00', '06:00', 'Asia/Jakarta'));

        // 18:30:00 UTC = 01:30:00 WIB (tengah malam -> tenang)
        $afterMidnightUtc = CarbonImmutable::parse('2026-12-31 18:30:00', 'UTC');
        $this->assertTrue(QuietHours::isQuiet($afterMidnightUtc, '22:00', '06:00', 'Asia/Jakarta'));

        // 22:59:59 UTC = 05:59:59 WIB (1 detik sebelum selesai -> masih tenang)
        $justBeforeEndUtc = CarbonImmutable::parse('2026-12-31 22:59:59', 'UTC');
        $this->assertTrue(QuietHours::isQuiet($justBeforeEndUtc, '22:00', '06:00', 'Asia/Jakarta'));

        // 23:00:00 UTC = 06:00:00 WIB (tepat selesai -> tidak tenang)
        $exactEndUtc = CarbonImmutable::parse('2026-12-31 23:00:00', 'UTC');
        $this->assertFalse(QuietHours::isQuiet($exactEndUtc, '22:00', '06:00', 'Asia/Jakarta'));

        // Bila jam tenang dimatikan -> selalu false walau pukul 23:00 WIB
        $this->assertFalse(QuietHours::isQuiet($afterMidnightUtc, '22:00', '06:00', 'Asia/Jakarta', false));
    }

    public function test_notification_text_builder_preview_generic_and_truncation(): void
    {
        // Alert semangat & ingetin (pratinjau vs hide_preview)
        $encourage = NotificationTextBuilder::forAlert('Ilyasa', 'encourage', 'Semangat belajar kalkulusnya!', false);
        $this->assertSame('Alert dari Ilyasa', $encourage->title);
        $this->assertSame('Semangat belajar kalkulusnya!', $encourage->body);

        $remind = NotificationTextBuilder::forAlert('Ilyasa', 'remind', 'Jangan lupa kumpulin tugas!', false);
        $this->assertSame('Ilyasa ngingetin kamu', $remind->title);
        $this->assertSame('Jangan lupa kumpulin tugas!', $remind->body);

        $hiddenAlert = NotificationTextBuilder::forAlert('Ilyasa', 'remind', 'Rahasia tugas!', true);
        $this->assertSame('Alert dari Ilyasa', $hiddenAlert->title);
        $this->assertSame('Ada alert baru buat kamu.', $hiddenAlert->body);

        // Pesan (pratinjau vs hide_preview)
        $msg = NotificationTextBuilder::forMessage('Wangi', 'Aku udah mulai sesi fokus nih', false);
        $this->assertSame('Pesan dari Wangi', $msg->title);
        $this->assertSame('Aku udah mulai sesi fokus nih', $msg->body);

        $hiddenMsg = NotificationTextBuilder::forMessage('Wangi', 'Isi pesan pribadi', true);
        $this->assertSame('Pesan dari Wangi', $hiddenMsg->title);
        $this->assertSame('Ada pesan baru.', $hiddenMsg->body);

        // Deadline (ketiga slot: pratinjau vs hide_preview)
        $dlEvening = NotificationTextBuilder::forTaskDeadline('evening', 'Laporan Praktikum Fisika', false);
        $this->assertSame('Besok ada deadline', $dlEvening->title);
        $this->assertSame('Laporan Praktikum Fisika', $dlEvening->body);
        $this->assertSame(
            'Ada tugas yang jatuh tempo besok.',
            NotificationTextBuilder::forTaskDeadline('evening', 'Laporan Praktikum Fisika', true)->body
        );

        $dl2h = NotificationTextBuilder::forTaskDeadline('2h', 'Kuis Aljabar Linear', true);
        $this->assertSame('Deadline 2 jam lagi', $dl2h->title);
        $this->assertSame('Ada tugas yang segera jatuh tempo.', $dl2h->body);

        $dlMorning = NotificationTextBuilder::forTaskDeadline('morning', 'Presentasi Proyek', true);
        $this->assertSame('Deadline hari ini', $dlMorning->title);
        $this->assertSame('Ada tugas yang jatuh tempo hari ini.', $dlMorning->body);

        // Timer & Agenda & Uji
        $timerFocus = NotificationTextBuilder::forTimer('focus');
        $this->assertSame('Fokus selesai', $timerFocus->title);
        $this->assertSame('Waktunya jeda, minum dulu.', $timerFocus->body);

        $timerBreak = NotificationTextBuilder::forTimer('break');
        $this->assertSame('Jeda habis', $timerBreak->title);
        $this->assertSame('Balik fokus yuk.', $timerBreak->body);

        $agendaHidden = NotificationTextBuilder::forAgenda('Belajar Bareng di Perpus', true);
        $this->assertSame('30 menit lagi', $agendaHidden->title);
        $this->assertSame('Ada agenda sebentar lagi.', $agendaHidden->body);

        $testPayload = NotificationTextBuilder::forTest('https://evil.example.com/steal');
        $this->assertSame('Tes dari Wabul', $testPayload->title);
        $this->assertSame('Notifikasi berhasil sampai.', $testPayload->body);
        $this->assertSame('/', $testPayload->url);

        // Pemotongan teks panjang > 120 karakter & pembersihan newline
        $longText = str_repeat('Belajarfokus ', 15) . "\n\tbaris kedua";
        $truncated = NotificationTextBuilder::truncatePlainText($longText, 120);
        $this->assertLessThanOrEqual(120, mb_strlen($truncated));
        $this->assertStringEndsWith('...', $truncated);
        $this->assertStringNotContainsString("\n", $truncated);
    }

    public function test_push_endpoint_validator_enforces_https_known_hosts_ssrf_and_keys(): void
    {
        $allowed = [
            'fcm.googleapis.com',
            'push.services.mozilla.com',
            'push.apple.com',
            'notify.windows.com',
        ];

        $this->assertNull(PushEndpointValidator::validateEndpoint('https://fcm.googleapis.com/fcm/send/abc123', $allowed));
        $this->assertNull(PushEndpointValidator::validateEndpoint('https://updates.push.services.mozilla.com/wpush/v2/abc', $allowed));
        $this->assertNull(PushEndpointValidator::validateEndpoint('https://web.push.apple.com/QH123', $allowed));
        $this->assertNull(PushEndpointValidator::validateEndpoint('https://wns2-sg2p.notify.windows.com/w/?token=xyz', $allowed));

        // Non-HTTPS ditolak
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('http://fcm.googleapis.com/fcm/send/abc', $allowed));

        // Host tidak dikenal atau jebakan akhiran domain palsu ditolak
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://evil.example.com/push', $allowed));
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://evilfcm.googleapis.com/fcm/send/abc', $allowed));

        // Localhost, domain privat, IP publik/privat, port kustom, dan kredensial URL ditolak (bahkan bila daftar host dilonggarkan)
        $broad = array_merge($allowed, ['localhost', 'local', '127.0.0.1', '192.168.1.1']);
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://localhost/push', $broad));
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://app.localhost/push', $broad));
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://printer.local/push', $broad));
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://127.0.0.1/push', $broad));
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://10.0.0.5/push', $broad));
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://192.168.1.1/push', $broad));
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://169.254.169.254/latest/meta-data', $broad));
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://[::1]/push', $broad));
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://fcm.googleapis.com:8443/fcm/send/abc', $allowed));
        $this->assertNotNull(PushEndpointValidator::validateEndpoint('https://user:secret@fcm.googleapis.com/fcm/send/abc', $allowed));

        // Validasi kunci base64url (65 byte uncompressed P-256 & 16 byte auth)
        $validP256dh = rtrim(strtr(base64_encode("\x04" . random_bytes(64)), '+/', '-_'), '=');
        $validAuth = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
        $this->assertSame([], PushEndpointValidator::validateKeys($validP256dh, $validAuth));

        $this->assertArrayHasKey('keys.p256dh', PushEndpointValidator::validateKeys('bukan+base64url/valid==', $validAuth));
        $this->assertArrayHasKey('keys.p256dh', PushEndpointValidator::validateKeys(rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='), $validAuth));
        $this->assertArrayHasKey('keys.auth', PushEndpointValidator::validateKeys($validP256dh, 'terlalu-pendek'));

        // Label perangkat
        $this->assertSame(
            'Chrome di Android',
            PushEndpointValidator::labelFromUserAgent('Mozilla/5.0 (Linux; Android 14; Pixel 7) AppleWebKit/537.36 Chrome/131.0.0.0 Mobile Safari/537.36')
        );
        $this->assertSame(
            'Safari di iPhone',
            PushEndpointValidator::labelFromUserAgent('Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) Version/17.5 Mobile/15E148 Safari/604.1')
        );
        $this->assertSame(
            'Edge di Windows',
            PushEndpointValidator::labelFromUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0')
        );
        $this->assertSame('Perangkat Web', PushEndpointValidator::labelFromUserAgent(''));
    }
}
