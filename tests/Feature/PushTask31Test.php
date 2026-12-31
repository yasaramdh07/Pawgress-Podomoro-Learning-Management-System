<?php

namespace Tests\Feature;

use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Notifications\FakePushTransport;
use App\Services\Notifications\NotificationDispatcher;
use App\Services\Notifications\NotificationTextBuilder;
use App\Services\Notifications\PushResult;
use App\Services\Notifications\PushTransport;
use Carbon\Carbon;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PushTask31Test extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array{p256dh: string, auth: string}
     */
    private function validPushKeys(): array
    {
        return [
            'p256dh' => rtrim(strtr(base64_encode("\x04" . random_bytes(64)), '+/', '-_'), '='),
            'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
        ];
    }

    private function createSubscriptionFor(User $user, string $suffix = 'device-1'): PushSubscription
    {
        $endpoint = "https://fcm.googleapis.com/fcm/send/{$suffix}";
        $keys = $this->validPushKeys();

        return PushSubscription::query()->create([
            'user_id' => $user->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
            'p256dh' => $keys['p256dh'],
            'auth' => $keys['auth'],
            'content_encoding' => 'aes128gcm',
            'user_agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/131.0.0.0 Mobile Safari/537.36',
            'label' => 'Chrome di Android',
            'last_used_at' => now()->subHour(),
            'failed_count' => 0,
        ]);
    }

    public function test_subscription_validation_rejects_non_https_unknown_hosts_private_ips_and_invalid_keys(): void
    {
        $user = User::factory()->create();
        $keys = $this->validPushKeys();

        // HTTP biasa ditolak
        $this->actingAs($user)
            ->postJson('/push/subscriptions', [
                'endpoint' => 'http://fcm.googleapis.com/fcm/send/abc',
                'keys' => $keys,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['endpoint']);

        // Host di luar daftar penyedia ditolak
        $this->actingAs($user)
            ->postJson('/push/subscriptions', [
                'endpoint' => 'https://attacker.example.org/push/abc',
                'keys' => $keys,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['endpoint']);

        // IP privat dan localhost ditolak
        foreach ([
            'https://localhost/push/abc',
            'https://127.0.0.1/push/abc',
            'https://192.168.1.10/push/abc',
            'https://10.0.0.2/push/abc',
            'https://[::1]/push/abc',
        ] as $forbiddenUrl) {
            $this->actingAs($user)
                ->postJson('/push/subscriptions', [
                    'endpoint' => $forbiddenUrl,
                    'keys' => $keys,
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['endpoint']);
        }

        // Kunci tidak valid ditolak
        $this->actingAs($user)
            ->postJson('/push/subscriptions', [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/valid-token',
                'keys' => [
                    'p256dh' => 'kunci-rusak!!!',
                    'auth' => 'pendek',
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['keys.p256dh', 'keys.auth']);

        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_subscription_upsert_ten_device_limit_and_ownership_policy(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $firstEndpoint = 'https://fcm.googleapis.com/fcm/send/alice-dev-1';
        $keys1 = $this->validPushKeys();

        // Langganan pertama tersimpan dengan label dari User-Agent
        $this->actingAs($alice)
            ->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) Chrome/131.0.0.0 Mobile Safari/537.36')
            ->postJson('/push/subscriptions', [
                'endpoint' => $firstEndpoint,
                'keys' => $keys1,
            ])
            ->assertCreated()
            ->assertJsonPath('subscription.label', 'Chrome di Android');

        $this->assertDatabaseCount('push_subscriptions', 1);

        // Upsert endpoint yang sama memperbarui kunci tanpa menambah baris baru
        $rotatedKeys = $this->validPushKeys();
        $this->actingAs($alice)
            ->postJson('/push/subscriptions', [
                'endpoint' => $firstEndpoint,
                'keys' => $rotatedKeys,
            ])
            ->assertCreated();

        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertSame($rotatedKeys['auth'], PushSubscription::firstOrFail()->auth);

        // Tambah sampai genap 10 perangkat milik Alice
        for ($i = 2; $i <= 10; $i++) {
            $this->actingAs($alice)
                ->postJson('/push/subscriptions', [
                    'endpoint' => "https://fcm.googleapis.com/fcm/send/alice-dev-{$i}",
                    'keys' => $this->validPushKeys(),
                ])
                ->assertCreated();
        }

        $this->assertSame(10, $alice->pushSubscriptions()->count());

        // Perangkat ke-11 ditolak dengan pesan sesuai spesifikasi
        $this->actingAs($alice)
            ->postJson('/push/subscriptions', [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/alice-dev-11',
                'keys' => $this->validPushKeys(),
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Maksimal 10 perangkat. Hapus salah satu dulu.');

        // Upsert perangkat lama (ke-10) tetap berhasil walau sudah mencapai batas 10
        $this->actingAs($alice)
            ->postJson('/push/subscriptions', [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/alice-dev-10',
                'keys' => $this->validPushKeys(),
            ])
            ->assertCreated();

        // Pengguna lain (Bob) TIDAK BISA menghapus langganan milik Alice
        $aliceSub = $alice->pushSubscriptions()->firstOrFail();
        $this->actingAs($bob)
            ->deleteJson("/push/subscriptions/{$aliceSub->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('push_subscriptions', ['id' => $aliceSub->id]);

        // Alice bisa menghapus langganan miliknya sendiri
        $this->actingAs($alice)
            ->deleteJson("/push/subscriptions/{$aliceSub->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Notifikasi di perangkat itu dihentikan.');

        $this->assertDatabaseMissing('push_subscriptions', ['id' => $aliceSub->id]);
    }

    public function test_notification_settings_defaults_time_validation_and_private_vapid_never_exposed(): void
    {
        config()->set('pawgress.push.vapid.public_key', 'PUBLIC_VAPID_TEST_KEY_12345');
        config()->set('pawgress.push.vapid.private_key', 'SUPER_SECRET_PRIVATE_VAPID_KEY_DO_NOT_LEAK');

        $user = User::factory()->create();

        $page = $this->actingAs($user)->get('/notifikasi');
        $page->assertOk();
        $page->assertSee('PUBLIC_VAPID_TEST_KEY_12345', false);
        $page->assertDontSee('SUPER_SECRET_PRIVATE_VAPID_KEY_DO_NOT_LEAK', false);

        $home = $this->actingAs($user)->get('/');
        $home->assertOk();
        $home->assertDontSee('SUPER_SECRET_PRIVATE_VAPID_KEY_DO_NOT_LEAK', false);

        // Nilai bawaan sesuai PRD 4.3, 4.4, dan 4.6
        $setting = NotificationSetting::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertTrue($setting->alert);
        $this->assertTrue($setting->message);
        $this->assertTrue($setting->task_deadline);
        $this->assertTrue($setting->timer);
        $this->assertFalse($setting->agenda);
        $this->assertTrue($setting->deadline_evening);
        $this->assertTrue($setting->deadline_2h);
        $this->assertFalse($setting->deadline_morning);
        $this->assertTrue($setting->quiet_enabled);
        $this->assertSame('22:00', $setting->quiet_start);
        $this->assertSame('06:00', $setting->quiet_end);
        $this->assertFalse($setting->hide_preview);

        // Validasi format jam tenang HH:MM
        $this->actingAs($user)
            ->putJson('/notifikasi/pengaturan', [
                'alert' => true,
                'message' => true,
                'task_deadline' => true,
                'timer' => true,
                'agenda' => true,
                'deadline_evening' => true,
                'deadline_2h' => true,
                'deadline_morning' => true,
                'quiet_enabled' => true,
                'quiet_start' => '25:99',
                'quiet_end' => '6:00',
                'hide_preview' => true,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['quiet_start', 'quiet_end']);

        // Simpan pengaturan valid
        $this->actingAs($user)
            ->putJson('/notifikasi/pengaturan', [
                'alert' => true,
                'message' => false,
                'task_deadline' => true,
                'timer' => false,
                'agenda' => true,
                'deadline_evening' => false,
                'deadline_2h' => true,
                'deadline_morning' => true,
                'quiet_enabled' => true,
                'quiet_start' => '21:30',
                'quiet_end' => '05:30',
                'hide_preview' => true,
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Pengaturan disimpan.');

        $setting->refresh();
        $this->assertFalse($setting->message);
        $this->assertTrue($setting->agenda);
        $this->assertSame('21:30', $setting->quiet_start);
        $this->assertSame('05:30', $setting->quiet_end);
        $this->assertTrue($setting->hide_preview);
    }

    public function test_dispatcher_handles_disabled_quiet_hours_dedupe_multidevice_expired_failures_test_bypass_and_log_privacy(): void
    {
        $fakeTransport = new FakePushTransport();
        $this->app->instance(PushTransport::class, $fakeTransport);

        $user = User::factory()->create();
        $sub1 = $this->createSubscriptionFor($user, 'sub-1');
        $sub2 = $this->createSubscriptionFor($user, 'sub-2');

        $dispatcher = app(NotificationDispatcher::class);

        // Siang hari di luar jam tenang: 13:00 WIB = 06:00 UTC
        Carbon::setTestNow(Carbon::parse('2026-12-31 06:00:00', 'UTC'));

        // 1. Jenis mati (agenda bawaan = false) -> dilewati & tercatat skipped_disabled
        $resDisabled = $dispatcher->send(
            $user,
            NotificationLog::TYPE_AGENDA,
            fn (bool $hide) => NotificationTextBuilder::forAgenda('Rapat Rahasia Super Penting', $hide),
            'event:99:2026-12-31'
        );
        $this->assertSame(NotificationLog::STATUS_SKIPPED_DISABLED, $resDisabled['status']);
        $this->assertCount(0, $fakeTransport->sent);

        // 2. Pengiriman normal ke beberapa perangkat + anti-dobel pada pemanggilan kedua
        $secretBody = 'TEKS_RAHASIA_ALERT_YANG_TIDAK_BOLEH_MASUK_LOG_98765';
        $resSent = $dispatcher->send(
            $user,
            NotificationLog::TYPE_ALERT,
            fn (bool $hide) => NotificationTextBuilder::forAlert('Ilyasa', 'encourage', $secretBody, $hide),
            'message:101'
        );
        $this->assertSame(NotificationLog::STATUS_SENT, $resSent['status']);
        $this->assertSame(2, $resSent['sent']);
        $this->assertCount(2, $fakeTransport->sent);
        $this->assertSame(86400, $fakeTransport->sent[0]['options']['TTL']);
        $this->assertSame('high', $fakeTransport->sent[0]['options']['urgency']);

        // Panggilan kedua dengan dedupe_key yang sama TIDAK mengirim lagi
        $resDupe = $dispatcher->send(
            $user,
            NotificationLog::TYPE_ALERT,
            fn (bool $hide) => NotificationTextBuilder::forAlert('Ilyasa', 'encourage', $secretBody, $hide),
            'message:101'
        );
        $this->assertSame('duplicate', $resDupe['status']);
        $this->assertCount(2, $fakeTransport->sent);

        // 3. Jam tenang (23:30 WIB = 16:30 UTC) -> dilewati & tercatat skipped_quiet
        Carbon::setTestNow(Carbon::parse('2026-12-31 16:30:00', 'UTC'));
        $resQuiet = $dispatcher->send(
            $user,
            NotificationLog::TYPE_MESSAGE,
            fn (bool $hide) => NotificationTextBuilder::forMessage('Ilyasa', 'Selamat malam!', $hide),
            'message:102'
        );
        $this->assertSame(NotificationLog::STATUS_SKIPPED_QUIET, $resQuiet['status']);
        $this->assertCount(2, $fakeTransport->sent);

        // 4. Jenis "test" melewati jam tenang, pilihan jenis mati, dan anti-dobel
        $setting = NotificationSetting::forUser($user);
        $setting->update(['alert' => false, 'message' => false, 'timer' => false]);

        $resTest1 = $dispatcher->send($user, NotificationLog::TYPE_TEST, NotificationTextBuilder::forTest(), 'manual-test');
        $resTest2 = $dispatcher->send($user, NotificationLog::TYPE_TEST, NotificationTextBuilder::forTest(), 'manual-test');
        $this->assertSame(NotificationLog::STATUS_SENT, $resTest1['status']);
        $this->assertSame(NotificationLog::STATUS_SENT, $resTest2['status']);

        // Endpoint POST /push/test hanya mengirim ke perangkat yang meminta (sub1), bukan sub2, dan dibatasi 5/menit
        $beforeCount = count($fakeTransport->sent);
        $this->actingAs($user)
            ->postJson('/push/test', ['endpoint' => $sub1->endpoint])
            ->assertOk()
            ->assertJsonPath('message', 'Notifikasi uji dikirim. Cek HP kamu.');
        $this->assertCount($beforeCount + 1, $fakeTransport->sent);
        $this->assertSame($sub1->id, $fakeTransport->sent[$beforeCount]['subscription_id']);

        // 5. Respons 404 dan 410 menghapus langganan; kegagalan lain menaikkan failed_count
        Carbon::setTestNow(Carbon::parse('2026-12-31 07:00:00', 'UTC'));
        $setting->update(['alert' => true]);

        $sub404 = $this->createSubscriptionFor($user, 'sub-404');
        $sub410 = $this->createSubscriptionFor($user, 'sub-410');
        $sub500 = $this->createSubscriptionFor($user, 'sub-500');

        $fakeTransport->respondForEndpoint($sub1->endpoint, PushResult::sent(201));
        $fakeTransport->respondForEndpoint($sub2->endpoint, PushResult::sent(201));
        $fakeTransport->respondForEndpoint($sub404->endpoint, PushResult::expired(404));
        $fakeTransport->respondForEndpoint($sub410->endpoint, PushResult::expired(410));
        $fakeTransport->respondForEndpoint($sub500->endpoint, PushResult::failed(500, 'http_500'));

        $mixedRes = $dispatcher->send(
            $user,
            NotificationLog::TYPE_ALERT,
            NotificationTextBuilder::forAlert('Ilyasa', 'encourage', 'Cek perangkat'),
            'message:103'
        );

        $this->assertSame(NotificationLog::STATUS_SENT, $mixedRes['status']);
        $this->assertSame(2, $mixedRes['sent']);
        $this->assertSame(2, $mixedRes['expired']);
        $this->assertSame(1, $mixedRes['failed']);

        $this->assertDatabaseMissing('push_subscriptions', ['id' => $sub404->id]);
        $this->assertDatabaseMissing('push_subscriptions', ['id' => $sub410->id]);
        $this->assertDatabaseHas('push_subscriptions', [
            'id' => $sub500->id,
            'failed_count' => 1,
        ]);

        // 6. Privasi log: tabel notification_logs tidak punya kolom isi/judul dan tidak menyimpan teks rahasia
        $columns = Schema::getColumnListing('notification_logs');
        $this->assertNotContains('title', $columns);
        $this->assertNotContains('body', $columns);
        $this->assertNotContains('payload', $columns);

        foreach (NotificationLog::all() as $logRow) {
            $serialized = json_encode($logRow->toArray());
            $this->assertStringNotContainsString($secretBody, (string) $serialized);
            $this->assertStringNotContainsString('Rapat Rahasia Super Penting', (string) $serialized);
        }
    }

    public function test_all_new_routes_require_authentication_csrf_and_test_push_is_rate_limited(): void
    {
        // Tamu wajib login
        $this->get('/notifikasi')->assertRedirect('/login');
        $this->putJson('/notifikasi/pengaturan', [])->assertUnauthorized();
        $this->postJson('/push/subscriptions', [])->assertUnauthorized();
        $this->deleteJson('/push/subscriptions/1')->assertUnauthorized();
        $this->postJson('/push/test', [])->assertUnauthorized();

        // Pastikan seluruh route baru berada di bawah grup middleware 'web' (CSRF aktif) dan tidak mengecualikan PreventRequestForgery
        $router = app('router')->getRoutes();
        foreach ([
            ['GET', '/notifikasi'],
            ['PUT', '/notifikasi/pengaturan'],
            ['POST', '/push/subscriptions'],
            ['DELETE', '/push/subscriptions/1'],
            ['POST', '/push/test'],
        ] as [$method, $uri]) {
            $route = $router->match(\Illuminate\Http\Request::create($uri, $method));
            $this->assertContains('web', $route->gatherMiddleware());
            $this->assertNotContains(PreventRequestForgery::class, $route->excludedMiddleware());
            $this->assertNotContains('web', $route->excludedMiddleware());
        }

        // Rate limit POST /push/test maksimal 5 kali per menit per pengguna
        $fakeTransport = new FakePushTransport();
        $this->app->instance(PushTransport::class, $fakeTransport);

        $user = User::factory()->create();
        $sub = $this->createSubscriptionFor($user, 'rate-limit-sub');

        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($user)
                ->postJson('/push/test', ['endpoint' => $sub->endpoint])
                ->assertOk();
        }

        $this->actingAs($user)
            ->postJson('/push/test', ['endpoint' => $sub->endpoint])
            ->assertStatus(429);
    }

    public function test_make_vapid_keys_command_prints_keys_without_writing_env_or_files(): void
    {
        $envPath = base_path('.env');
        $envExisted = is_file($envPath);
        $envHashBefore = $envExisted ? sha1_file($envPath) : null;

        $this->artisan('pawgress:make-vapid-keys')
            ->expectsOutputToContain('VAPID_PUBLIC_KEY=')
            ->expectsOutputToContain('VAPID_PRIVATE_KEY=')
            ->expectsOutputToContain('VAPID_SUBJECT=')
            ->assertExitCode(0);

        $this->assertSame($envExisted, is_file($envPath));
        if ($envExisted) {
            $this->assertSame($envHashBefore, sha1_file($envPath));
        }
    }
}
