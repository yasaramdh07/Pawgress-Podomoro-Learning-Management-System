<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\PushSubscription;
use App\Models\Task;
use App\Models\User;
use App\Services\AlertService;
use App\Services\Notifications\FakePushTransport;
use App\Services\Notifications\PushNotifier;
use App\Services\Notifications\PushResult;
use App\Services\Notifications\PushTransport;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PushTask32Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Setel waktu bawaan test ke siang hari (13:00 WIB = 06:00 UTC) di luar jam tenang 22:00-06:00
        Carbon::setTestNow(Carbon::parse('2026-12-31 06:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function bindFakeTransport(): FakePushTransport
    {
        $fake = new FakePushTransport();
        $this->app->instance(PushTransport::class, $fake);

        return $fake;
    }

    private function addSubscription(User $user, string $suffix): PushSubscription
    {
        $endpoint = "https://fcm.googleapis.com/fcm/send/{$suffix}";

        return PushSubscription::query()->create([
            'user_id' => $user->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
            'p256dh' => rtrim(strtr(base64_encode("\x04" . random_bytes(64)), '+/', '-_'), '='),
            'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
            'content_encoding' => 'aes128gcm',
            'user_agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/131.0.0.0 Mobile Safari/537.36',
            'label' => 'Chrome di Android',
            'last_used_at' => now()->subMinutes(10),
            'failed_count' => 0,
        ]);
    }

    public function test_alert_and_message_pushes_go_only_to_partner_devices_never_to_sender(): void
    {
        $fake = $this->bindFakeTransport();

        $sender = User::factory()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);

        $senderSub = $this->addSubscription($sender, 'sender-phone');
        $partnerSub1 = $this->addSubscription($partner, 'partner-phone');
        $partnerSub2 = $this->addSubscription($partner, 'partner-laptop');

        // 1. Kirim Alert Semangat lewat endpoint HTTP POST /alerts (menguji afterResponse)
        $this->actingAs($sender)
            ->post('/alerts', [
                'alert_type' => Message::ALERT_ENCOURAGE,
                'body' => 'Semangat belajarnya hari ini!',
            ])
            ->assertRedirect();

        $this->assertCount(2, $fake->sent);
        foreach ($fake->sent as $delivery) {
            $this->assertSame($partner->id, $delivery['user_id']);
            $this->assertNotSame($senderSub->id, $delivery['subscription_id']);
            $this->assertSame('Alert dari Ilyasa', $delivery['payload']->title);
            $this->assertSame('Semangat belajarnya hari ini!', $delivery['payload']->body);
            $this->assertSame('/alerts', $delivery['payload']->url);
            $this->assertSame('alert', $delivery['payload']->tag);
            $this->assertSame('high', $delivery['options']['urgency']);
        }
        $this->assertEqualsCanonicalizing(
            [$partnerSub1->id, $partnerSub2->id],
            array_column($fake->sent, 'subscription_id')
        );

        // 2. Kirim Pesan lewat endpoint HTTP POST /messages (menguji afterResponse)
        $fake->sent = [];

        $this->actingAs($sender)
            ->post('/messages', [
                'body' => 'Nanti malam kita review catatan bareng yuk.',
            ])
            ->assertRedirect(route('messages.index'));

        $this->assertCount(2, $fake->sent);
        $expectedTag = 'conversation:' . min($sender->id, $partner->id) . '-' . max($sender->id, $partner->id);

        foreach ($fake->sent as $delivery) {
            $this->assertSame($partner->id, $delivery['user_id']);
            $this->assertNotSame($senderSub->id, $delivery['subscription_id']);
            $this->assertSame('Pesan dari Ilyasa', $delivery['payload']->title);
            $this->assertSame('Nanti malam kita review catatan bareng yuk.', $delivery['payload']->body);
            $this->assertSame('/messages', $delivery['payload']->url);
            $this->assertSame($expectedTag, $delivery['payload']->tag);
            $this->assertSame('normal', $delivery['options']['urgency']);
        }
    }

    public function test_disabled_alert_or_message_type_skips_push_delivery(): void
    {
        $fake = $this->bindFakeTransport();

        $sender = User::factory()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);
        $this->addSubscription($partner, 'partner-phone');

        $partnerSettings = NotificationSetting::forUser($partner);
        $partnerSettings->update([
            'alert' => false,
            'message' => false,
        ]);

        $this->actingAs($sender)->post('/alerts', [
            'alert_type' => Message::ALERT_ENCOURAGE,
            'body' => 'Tetap semangat!',
        ])->assertRedirect();

        $this->actingAs($sender)->post('/messages', [
            'body' => 'Halo!',
        ])->assertRedirect();

        $this->assertCount(0, $fake->sent);
        $this->assertSame(
            2,
            NotificationLog::query()
                ->where('user_id', $partner->id)
                ->where('status', NotificationLog::STATUS_SKIPPED_DISABLED)
                ->count()
        );
    }

    public function test_quiet_hours_skip_push_while_keeping_alert_overlay_and_inbox_waiting_in_app(): void
    {
        $fake = $this->bindFakeTransport();

        $sender = User::factory()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);
        $this->addSubscription($partner, 'partner-phone');

        // Pukul 23:15 WIB = 16:15 UTC (masuk jam tenang bawaan 22:00-06:00)
        Carbon::setTestNow(Carbon::parse('2026-12-31 16:15:00', 'UTC'));

        $this->actingAs($sender)->post('/alerts', [
            'alert_type' => Message::ALERT_ENCOURAGE,
            'body' => 'Istirahat yang cukup ya!',
        ])->assertRedirect();

        $this->actingAs($sender)->post('/messages', [
            'body' => 'Besok pagi lanjut lagi.',
        ])->assertRedirect();

        // Tidak ada push yang dikirim selama jam tenang
        $this->assertCount(0, $fake->sent);

        $alert = Message::query()->alerts()->firstOrFail();
        $msg = Message::query()->regularMessages()->firstOrFail();

        // Alert masih menunggu overlay (shown_at === null) dan pesan masih belum dibaca (read_at === null)
        $this->assertNull($alert->shown_at);
        $this->assertNull($msg->read_at);

        // Saat pasangan membuka web, overlay alert tetap muncul normal sekali saja
        $openPage = $this->actingAs($partner)->get('/');
        $openPage->assertOk();
        $openPage->assertSee('Istirahat yang cukup ya!');
        $this->assertNotNull($alert->fresh()->shown_at);
    }

    public function test_hide_preview_uses_generic_copy_and_linked_task_title_never_leaks_into_alert_push(): void
    {
        $fake = $this->bindFakeTransport();

        $sender = User::factory()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);
        $this->addSubscription($partner, 'partner-phone');

        $secretTaskTitle = 'JUDUL_TUGAS_TERTAUT_YANG_TIDAK_BOLEH_IKUT_KE_PUSH_777';
        $partnerTask = Task::query()->create([
            'user_id' => $partner->id,
            'title' => $secretTaskTitle,
            'priority' => 'high',
            'status' => Task::STATUS_TODO,
            'is_private' => false,
            'deadline' => now()->addDay(),
        ]);

        // 1. Saat hide_preview = false, alert Ingetin dengan tautan tugas memakai judul "{nama} ngingetin kamu"
        //    tetapi TIDAK memuat judul tugas yang tertaut di dalam payload push
        $this->actingAs($sender)->post('/alerts', [
            'alert_type' => Message::ALERT_REMIND,
            'body' => 'Jangan lupa cek tugas yang ini ya!',
            'task_id' => $partnerTask->id,
        ])->assertRedirect();

        $this->assertCount(1, $fake->sent);
        $remindPayload = $fake->sent[0]['payload'];
        $this->assertSame('Ilyasa ngingetin kamu', $remindPayload->title);
        $this->assertSame('Jangan lupa cek tugas yang ini ya!', $remindPayload->body);
        $this->assertStringNotContainsString($secretTaskTitle, $remindPayload->toJson());

        // 2. Saat hide_preview = true, alert dan pesan memakai teks generik tanpa membocorkan isi maupun judul tugas
        $fake->sent = [];
        NotificationSetting::forUser($partner)->update(['hide_preview' => true]);

        $secretAlertText = 'ISI_ALERT_PRIBADI_RAHASIA_111';
        $secretMsgText = 'ISI_PESAN_PRIBADI_RAHASIA_222';

        $this->actingAs($sender)->post('/alerts', [
            'alert_type' => Message::ALERT_REMIND,
            'body' => $secretAlertText,
            'task_id' => $partnerTask->id,
        ])->assertRedirect();

        $this->actingAs($sender)->post('/messages', [
            'body' => $secretMsgText,
        ])->assertRedirect();

        $this->assertCount(2, $fake->sent);

        $hiddenAlertPayload = $fake->sent[0]['payload'];
        $this->assertSame('Alert dari Ilyasa', $hiddenAlertPayload->title);
        $this->assertSame('Ada alert baru buat kamu.', $hiddenAlertPayload->body);
        $this->assertStringNotContainsString($secretAlertText, $hiddenAlertPayload->toJson());
        $this->assertStringNotContainsString($secretTaskTitle, $hiddenAlertPayload->toJson());

        $hiddenMsgPayload = $fake->sent[1]['payload'];
        $this->assertSame('Pesan dari Ilyasa', $hiddenMsgPayload->title);
        $this->assertSame('Ada pesan baru.', $hiddenMsgPayload->body);
        $this->assertStringNotContainsString($secretMsgText, $hiddenMsgPayload->toJson());
    }

    public function test_tapping_alert_notification_url_renders_overlay_once_without_marking_shown_prematurely(): void
    {
        $fake = $this->bindFakeTransport();

        $sender = User::factory()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);
        $this->addSubscription($partner, 'partner-phone');

        $this->actingAs($sender)->post('/alerts', [
            'alert_type' => Message::ALERT_ENCOURAGE,
            'body' => 'Kejutan semangat siang!',
        ])->assertRedirect();

        $this->assertCount(1, $fake->sent);
        $notificationUrl = $fake->sent[0]['payload']->url;

        // Tautan notifikasi bersih ke halaman Alert tanpa parameter URL pemicu overlay
        $this->assertSame('/alerts', $notificationUrl);
        $this->assertStringNotContainsString('?', $notificationUrl);

        $alert = Message::query()->alerts()->firstOrFail();
        // Push TIDAK menandai alert sebagai sudah tampil sebelum halaman dirender
        $this->assertNull($alert->shown_at);

        // Pasangan mengetuk notifikasi -> membuka /alerts -> overlay ter-render dengan antrean alert
        $firstOpen = $this->actingAs($partner)->get($notificationUrl);
        $firstOpen->assertOk();
        $firstOpen->assertSee('data-px-alert-overlay', false);
        $firstOpen->assertDontSee("data-px-alert-queue='[]'", false);
        $firstOpen->assertSee('Kejutan semangat siang!');
        $this->assertNotNull($alert->fresh()->shown_at);

        // Muat ulang kedua tidak memunculkan alert itu lagi di antrean overlay
        $secondOpen = $this->actingAs($partner)->get($notificationUrl);
        $secondOpen->assertOk();
        $secondOpen->assertSee("data-px-alert-queue='[]'", false);
    }

    public function test_deleted_message_is_skipped_dedupe_prevents_double_send_and_logs_contain_no_content(): void
    {
        $fake = $this->bindFakeTransport();

        $sender = User::factory()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);
        $this->addSubscription($partner, 'partner-phone');

        $notifier = app(PushNotifier::class);

        // 1. Pesan yang sudah ter-soft-delete sebelum push dieksekusi -> dilewati
        $deletedMessage = Message::query()->create([
            'sender_id' => $sender->id,
            'receiver_id' => $partner->id,
            'body' => 'Pesan yang batal dikirim',
            'kind' => Message::KIND_MESSAGE,
        ]);
        $deletedMessage->delete();

        $notifier->messageCreated($deletedMessage);
        $this->assertCount(0, $fake->sent);

        // 2. Anti-dobel: memanggil alertCreated / messageCreated dua kali hanya mengirim satu kali
        $secretText = 'TEKS_UNIK_RAHASIA_UNTUK_UJI_DEDUPE_DAN_PRIVASI_LOG_555';
        $liveAlert = Message::query()->create([
            'sender_id' => $sender->id,
            'receiver_id' => $partner->id,
            'body' => $secretText,
            'kind' => Message::KIND_ALERT,
            'alert_type' => Message::ALERT_ENCOURAGE,
        ]);

        $notifier->alertCreated($liveAlert);
        $notifier->alertCreated($liveAlert);

        $this->assertCount(1, $fake->sent);

        // 3. Log hanya berisi metadata & kunci "message:{id}", tidak pernah berisi isi teks
        $log = NotificationLog::query()
            ->where('user_id', $partner->id)
            ->where('type', NotificationLog::TYPE_ALERT)
            ->firstOrFail();

        $this->assertSame('message:' . $liveAlert->id, $log->dedupe_key);
        $this->assertSame(NotificationLog::STATUS_SENT, $log->status);
        $this->assertStringNotContainsString($secretText, (string) json_encode($log->toArray()));
    }

    public function test_transport_failures_do_not_break_alert_or_message_sending_and_rate_limited_alerts_do_not_trigger_push(): void
    {
        $fake = $this->bindFakeTransport()->throwOnSend(true);

        $sender = User::factory()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);
        $this->addSubscription($partner, 'partner-phone');

        // Walau transport melempar exception, pengiriman pesan dan alert tetap berhasil tanpa galat ke pengirim
        $this->actingAs($sender)
            ->post('/messages', ['body' => 'Pesan tetap tersimpan walau push gagal.'])
            ->assertRedirect(route('messages.index'));

        $this->assertDatabaseHas('messages', [
            'sender_id' => $sender->id,
            'receiver_id' => $partner->id,
            'kind' => Message::KIND_MESSAGE,
            'body' => 'Pesan tetap tersimpan walau push gagal.',
        ]);

        // Pemanggilan langsung PushNotifier juga tidak melempar exception
        $msg = Message::query()->regularMessages()->firstOrFail();
        app(PushNotifier::class)->messageCreated($msg);

        // Kembalikan transport ke mode sukses untuk menguji batas 5 alert per jam
        $fake->throwOnSend(false);
        $fake->sent = [];

        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($sender)
                ->post('/alerts', [
                    'alert_type' => Message::ALERT_ENCOURAGE,
                    'body' => "Alert ke-{$i}",
                ])
                ->assertRedirect();
        }

        $this->assertCount(5, $fake->sent);

        // Alert ke-6 dalam 1 jam ditolak oleh AlertService (5/jam) dan TIDAK memicu pengiriman push tambahan
        $sixthResponse = $this->actingAs($sender)
            ->from('/alerts')
            ->post('/alerts', [
                'alert_type' => Message::ALERT_ENCOURAGE,
                'body' => 'Alert ke-6 yang melewati batas',
            ]);

        $sixthResponse->assertRedirect('/alerts');
        $sixthResponse->assertSessionHasErrorsIn('alert', ['body']);
        $this->assertCount(5, $fake->sent);
    }

    public function test_direct_alert_service_rate_limit_rejection_never_dispatches_push(): void
    {
        $fake = $this->bindFakeTransport();

        $sender = User::factory()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);
        $this->addSubscription($partner, 'partner-phone');

        $alertService = app(AlertService::class);
        for ($i = 1; $i <= 5; $i++) {
            $alertService->send($sender, [
                'alert_type' => Message::ALERT_ENCOURAGE,
                'body' => "Alert langsung ke-{$i}",
            ]);
        }

        $this->assertCount(5, $fake->sent);

        $thrown = false;
        try {
            $alertService->send($sender, [
                'alert_type' => Message::ALERT_ENCOURAGE,
                'body' => 'Alert ke-6 langsung ditolak',
            ]);
        } catch (ValidationException) {
            $thrown = true;
        }

        $this->assertTrue($thrown);
        $this->assertCount(5, $fake->sent);
    }
}
