<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\FocusSession;
use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\PushSubscription;
use App\Models\SavingsGoal;
use App\Models\Task;
use App\Models\User;
use App\Services\FactoryResetService;
use App\Services\Notifications\DueReminderService;
use App\Services\Notifications\FakePushTransport;
use App\Services\Notifications\PushTransport;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PushTask33Test extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        foreach (glob(storage_path('backups/pawgress-*.sqlite')) ?: [] as $file) {
            @unlink($file);
        }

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

    public function test_deadline_reminders_respect_windows_privacy_date_only_slot_choices_reschedule_and_quiet_hours(): void
    {
        $fake = $this->bindFakeTransport();

        $alice = User::factory()->create(['name' => 'Alice', 'username' => 'alice']);
        $bob = User::factory()->create(['name' => 'Bob', 'username' => 'bob']);
        $this->addSubscription($alice, 'alice-phone');
        $this->addSubscription($bob, 'bob-phone');

        // Aktifkan ketiga slot deadline untuk Alice
        NotificationSetting::forUser($alice)->update([
            'task_deadline' => true,
            'deadline_evening' => true,
            'deadline_2h' => true,
            'deadline_morning' => true,
        ]);

        // Tugas privat Alice berdeadline 2027-01-10 14:00 WIB, ditambah tugas selesai & tugas tanpa jam (00:00 WIB)
        $privateTask = Task::query()->create([
            'user_id' => $alice->id,
            'title' => 'Skripsi Bab 4 Rahasia',
            'deadline' => Carbon::parse('2027-01-10 14:00:00', 'Asia/Jakarta')->utc(),
            'priority' => Task::PRIORITY_HIGH,
            'status' => Task::STATUS_TODO,
            'is_private' => true,
        ]);

        Task::query()->create([
            'user_id' => $alice->id,
            'title' => 'Tugas Sudah Selesai',
            'deadline' => Carbon::parse('2027-01-10 14:00:00', 'Asia/Jakarta')->utc(),
            'priority' => Task::PRIORITY_MEDIUM,
            'status' => Task::STATUS_DONE,
            'is_private' => false,
        ]);

        $dateOnlyTask = Task::query()->create([
            'user_id' => $alice->id,
            'title' => 'Kumpul Berkas Tanpa Jam',
            'deadline' => Carbon::parse('2027-01-10 00:00:00', 'Asia/Jakarta')->utc(),
            'priority' => Task::PRIORITY_MEDIUM,
            'status' => Task::STATUS_TODO,
            'is_private' => false,
        ]);

        // 1. Di luar jendela (31 menit setelah slot malam 19:00 -> 19:31 WIB): TIDAK dikirim
        Carbon::setTestNow(Carbon::parse('2027-01-09 19:31:00', 'Asia/Jakarta')->utc());
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(0, $fake->sent);

        // 2. Di dalam jendela (29 menit setelah slot malam 19:00 -> 19:29 WIB): dikirim HANYA ke Alice (pemilik), tugas selesai dilewati
        Carbon::setTestNow(Carbon::parse('2027-01-09 19:29:00', 'Asia/Jakarta')->utc());
        $this->artisan('pawgress:notify-due')->assertSuccessful();

        // Alice menerima 2 pengingat malam (privateTask & dateOnlyTask), Bob menerima 0
        $this->assertCount(2, $fake->sent);
        foreach ($fake->sent as $item) {
            $this->assertSame($alice->id, $item['user_id']);
            $this->assertSame('Besok ada deadline', $item['payload']->title);
            $this->assertNotSame('Tugas Sudah Selesai', $item['payload']->body);
        }
        $this->assertSame('/tasks#task-' . $privateTask->id, $fake->sent[0]['payload']->url);

        // 3. Deadline tanpa jam (00:00 WIB) TIDAK mendapat slot 2 jam sebelum (walau jam tenang dimatikan pada 22:05 WIB)
        $fake->sent = [];
        NotificationSetting::forUser($alice)->update(['quiet_enabled' => false]);
        Carbon::setTestNow(Carbon::parse('2027-01-09 22:05:00', 'Asia/Jakarta')->utc());
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(0, $fake->sent);

        // 4. Slot pagi 07:30 WIB (uji pada 07:59 WIB = +29 menit -> terkirim; matikan deadline_morning dulu -> dihormati tidak dikirim)
        NotificationSetting::forUser($alice)->update(['deadline_morning' => false]);
        Carbon::setTestNow(Carbon::parse('2027-01-10 07:59:00', 'Asia/Jakarta')->utc());
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(0, $fake->sent);

        NotificationSetting::forUser($alice)->update(['deadline_morning' => true]);
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(1, $fake->sent);
        $this->assertSame('Deadline hari ini', $fake->sent[0]['payload']->title);
        $this->assertSame('Skripsi Bab 4 Rahasia', $fake->sent[0]['payload']->body);

        // 5. Slot 2 jam sebelum (12:00 WIB): jalankan dua kali pada 12:10 WIB -> hanya 1 kiriman; lalu ubah deadline ke 15:00 WIB -> kunci baru terkirim pada 13:10 WIB!
        $fake->sent = [];
        Carbon::setTestNow(Carbon::parse('2027-01-10 12:10:00', 'Asia/Jakarta')->utc());
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(1, $fake->sent);
        $this->assertSame('Deadline 2 jam lagi', $fake->sent[0]['payload']->title);

        $fake->sent = [];
        $privateTask->update([
            'deadline' => Carbon::parse('2027-01-10 15:00:00', 'Asia/Jakarta')->utc(),
        ]);
        Carbon::setTestNow(Carbon::parse('2027-01-10 13:10:00', 'Asia/Jakarta')->utc());
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(1, $fake->sent);

        // 6. Jam tenang melewati pengiriman pengingat deadline (tugas berdeadline 01:00 dini hari -> slot 2h jatuh pukul 23:00 WIB saat jam tenang aktif)
        $fake->sent = [];
        NotificationSetting::forUser($alice)->update(['quiet_enabled' => true, 'quiet_start' => '22:00', 'quiet_end' => '06:00']);
        Task::query()->create([
            'user_id' => $alice->id,
            'title' => 'Tugas Tengah Malam',
            'deadline' => Carbon::parse('2027-01-11 01:00:00', 'Asia/Jakarta')->utc(),
            'priority' => Task::PRIORITY_MEDIUM,
            'status' => Task::STATUS_TODO,
            'is_private' => false,
        ]);
        Carbon::setTestNow(Carbon::parse('2027-01-10 23:05:00', 'Asia/Jakarta')->utc());
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(0, $fake->sent);
    }

    public function test_timer_reminders_enforce_20s_to_15m_window_skip_paused_do_not_mutate_session_and_deduplicate(): void
    {
        $fake = $this->bindFakeTransport();

        $user = User::factory()->create();
        $this->addSubscription($user, 'timer-phone');

        // Pukul 14:00 WIB = 07:00 UTC (di luar jam tenang)
        $phaseEnd = Carbon::parse('2027-01-10 07:00:00', 'UTC');

        $focusSession = FocusSession::factory()->create([
            'user_id' => $user->id,
            'status' => FocusSession::STATUS_ACTIVE,
            'phase' => FocusSession::PHASE_FOCUS,
            'phase_started_at' => $phaseEnd->copy()->subMinutes(25),
            'phase_ends_at' => $phaseEnd,
            'paused_remaining_sec' => null,
            'cycles_done' => 1,
        ]);

        // 19 detik setelah berakhir -> TIDAK dikirim (memberi kesempatan layar terbuka memajukan fase)
        Carbon::setTestNow($phaseEnd->copy()->addSeconds(19));
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(0, $fake->sent);

        // Sesi dijeda -> TIDAK dikirim walau sudah > 20 detik
        $focusSession->update(['paused_remaining_sec' => 300]);
        Carbon::setTestNow($phaseEnd->copy()->addSeconds(25));
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(0, $fake->sent);

        // Lanjutkan (tidak dijeda): 16 menit setelah berakhir -> TIDAK dikirim (sudah basi)
        $focusSession->update(['paused_remaining_sec' => null]);
        Carbon::setTestNow($phaseEnd->copy()->addMinutes(16));
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(0, $fake->sent);

        // 21 detik setelah berakhir -> DIKIRIM dengan teks Fokus selesai, dua kali jalan hanya 1 kiriman, dan data sesi TIDAK berubah!
        Carbon::setTestNow($phaseEnd->copy()->addSeconds(21));
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->artisan('pawgress:notify-due')->assertSuccessful();

        $this->assertCount(1, $fake->sent);
        $this->assertSame('Fokus selesai', $fake->sent[0]['payload']->title);
        $this->assertSame('Waktunya jeda, minum dulu.', $fake->sent[0]['payload']->body);
        $this->assertSame('/timer', $fake->sent[0]['payload']->url);
        $this->assertSame('high', $fake->sent[0]['options']['urgency']);

        $focusSession->refresh();
        $this->assertSame(FocusSession::STATUS_ACTIVE, $focusSession->status);
        $this->assertSame(FocusSession::PHASE_FOCUS, $focusSession->phase);
        $this->assertSame(1, $focusSession->cycles_done);
        $this->assertSame($phaseEnd->getTimestamp(), $focusSession->phase_ends_at->getTimestamp());

        // Fase jeda (break / long_break) memakai teks "Jeda habis" / "Balik fokus yuk."
        $fake->sent = [];
        $breakEnd = Carbon::parse('2027-01-10 08:00:00', 'UTC');
        $focusSession->update([
            'phase' => FocusSession::PHASE_LONG_BREAK,
            'phase_ends_at' => $breakEnd,
        ]);

        Carbon::setTestNow($breakEnd->copy()->addSeconds(30));
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(1, $fake->sent);
        $this->assertSame('Jeda habis', $fake->sent[0]['payload']->title);
        $this->assertSame('Balik fokus yuk.', $fake->sent[0]['payload']->body);
    }

    public function test_agenda_reminders_handle_personal_shared_no_time_and_exclude_savings_linked_events(): void
    {
        $fake = $this->bindFakeTransport();

        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);
        $this->addSubscription($alice, 'alice-phone');
        $this->addSubscription($bob, 'bob-phone');

        // Keduanya mengaktifkan jenis agenda
        NotificationSetting::forUser($alice)->update(['agenda' => true]);
        NotificationSetting::forUser($bob)->update(['agenda' => true]);

        // Agenda hari ini 2027-01-10
        Event::query()->create([
            'user_id' => $alice->id,
            'title' => 'Bimbingan Dosen Pribadi',
            'date' => '2027-01-10',
            'start_time' => '10:00',
            'is_shared' => false,
            'is_private' => false,
        ]);

        Event::query()->create([
            'user_id' => $alice->id,
            'title' => 'Belajar Bareng di Kafe',
            'date' => '2027-01-10',
            'start_time' => '14:00',
            'is_shared' => true,
            'is_private' => false,
        ]);

        // Agenda tanpa jam (seharian) -> dilewati
        Event::query()->create([
            'user_id' => $alice->id,
            'title' => 'Libur Semester Seharian',
            'date' => '2027-01-10',
            'start_time' => null,
            'is_shared' => true,
            'is_private' => false,
        ]);

        // Agenda tertaut Celengan (savings_goal_id != null) -> WAJIB dilewati walau punya jam mulai!
        $goal = SavingsGoal::query()->create([
            'created_by' => $alice->id,
            'title' => 'Tabungan Liburan Rahasia Rp5.000.000',
            'category' => SavingsGoal::CATEGORY_TRIP,
            'status' => SavingsGoal::STATUS_ACTIVE,
        ]);
        Event::query()->create([
            'user_id' => $alice->id,
            'title' => $goal->title,
            'date' => '2027-01-10',
            'start_time' => '10:00',
            'is_shared' => true,
            'is_private' => false,
            'savings_goal_id' => $goal->id,
        ]);

        // 1. Pukul 09:35 WIB (25 menit sebelum 10:00): agenda pribadi hanya ke Alice (bukan Bob), dan agenda Celengan tidak pernah dikirim!
        Carbon::setTestNow(Carbon::parse('2027-01-10 09:35:00', 'Asia/Jakarta')->utc());
        $this->artisan('pawgress:notify-due')->assertSuccessful();

        $this->assertCount(1, $fake->sent);
        $this->assertSame($alice->id, $fake->sent[0]['user_id']);
        $this->assertSame('30 menit lagi', $fake->sent[0]['payload']->title);
        $this->assertSame('Bimbingan Dosen Pribadi', $fake->sent[0]['payload']->body);

        // 2. Pukul 13:40 WIB (20 menit sebelum 14:00): agenda berdua dikirim ke Alice DAN Bob
        $fake->sent = [];
        Carbon::setTestNow(Carbon::parse('2027-01-10 13:40:00', 'Asia/Jakarta')->utc());

        // Bila Bob mematikan agenda sementara Alice menyalakannya, hanya Alice yang menerima
        NotificationSetting::forUser($bob)->update(['agenda' => false]);
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(1, $fake->sent);
        $this->assertSame($alice->id, $fake->sent[0]['user_id']);

        // Agenda berdua ke-2 dengan keduanya aktif -> terkirim ke kedua pengguna
        $fake->sent = [];
        NotificationSetting::forUser($bob)->update(['agenda' => true]);
        Event::query()->create([
            'user_id' => $alice->id,
            'title' => 'Diskusi Proyek Berdua',
            'date' => '2027-01-10',
            'start_time' => '16:00',
            'is_shared' => true,
            'is_private' => false,
        ]);
        Carbon::setTestNow(Carbon::parse('2027-01-10 15:30:00', 'Asia/Jakarta')->utc());
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(2, $fake->sent);
        $this->assertEqualsCanonicalizing([$alice->id, $bob->id], array_column($fake->sent, 'user_id'));
    }

    public function test_dry_run_prune_command_cron_heartbeat_warning_and_factory_reset_preservation(): void
    {
        $fake = $this->bindFakeTransport();
        Cache::forget(DueReminderService::LAST_RUN_CACHE_KEY);

        $owner = User::factory()->owner()->create([
            'password' => Hash::make('ownerpass99'),
        ]);
        $sub = $this->addSubscription($owner, 'owner-phone');
        $setting = NotificationSetting::forUser($owner);
        $setting->update(['agenda' => true]);

        Event::query()->create([
            'user_id' => $owner->id,
            'title' => 'Agenda Uji Dry Run',
            'date' => '2027-01-10',
            'start_time' => '11:00',
            'is_shared' => false,
            'is_private' => false,
        ]);

        // 1. --dry-run tidak mengirim push, tidak menulis notification_logs, dan tidak mencatat heartbeat cron
        Carbon::setTestNow(Carbon::parse('2027-01-10 10:35:00', 'Asia/Jakarta')->utc());
        $this->artisan('pawgress:notify-due --dry-run')
            ->expectsOutputToContain('[DRY-RUN]')
            ->assertSuccessful();

        $this->assertCount(0, $fake->sent);
        $this->assertDatabaseCount('notification_logs', 0);
        $this->assertNull(Cache::get(DueReminderService::LAST_RUN_CACHE_KEY));

        // 2. Eksekusi nyata mencatat heartbeat; 2 menit kemudian halaman /notifikasi menampilkan "2 menit lalu" tanpa peringatan
        $this->artisan('pawgress:notify-due')->assertSuccessful();
        $this->assertCount(1, $fake->sent);
        $this->assertDatabaseCount('notification_logs', 1);

        Carbon::setTestNow(Carbon::parse('2027-01-10 10:37:00', 'Asia/Jakarta')->utc());
        $healthyPage = $this->actingAs($owner)->get('/notifikasi');
        $healthyPage->assertOk();
        $healthyPage->assertSee('Pemeriksa pengingat terakhir berjalan: 2 menit lalu');
        $healthyPage->assertDontSee('Cron mungkin tidak berjalan');

        // Lebih dari 10 menit tanpa notify-due (mis. 12 menit lalu) -> halaman /notifikasi menampilkan peringatan
        Carbon::setTestNow(Carbon::parse('2027-01-10 10:47:00', 'Asia/Jakarta')->utc());
        $stalePage = $this->actingAs($owner)->get('/notifikasi');
        $stalePage->assertOk();
        $stalePage->assertSee('Pemeriksa pengingat terakhir berjalan: 12 menit lalu');
        $stalePage->assertSee('Cron mungkin tidak berjalan');

        // 3. pawgress:prune-notifications menghapus log > 30 hari dan mempertahankan log baru
        $oldLog = NotificationLog::query()->create([
            'user_id' => $owner->id,
            'type' => NotificationLog::TYPE_ALERT,
            'dedupe_key' => 'message:old-35d',
            'status' => NotificationLog::STATUS_SENT,
            'created_at' => now()->subDays(35),
        ]);
        $recentLog = NotificationLog::query()->create([
            'user_id' => $owner->id,
            'type' => NotificationLog::TYPE_ALERT,
            'dedupe_key' => 'message:recent-5d',
            'status' => NotificationLog::STATUS_SENT,
            'created_at' => now()->subDays(5),
        ]);

        $this->artisan('pawgress:prune-notifications')->assertSuccessful();
        $this->assertDatabaseMissing('notification_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('notification_logs', ['id' => $recentLog->id]);

        // 4. Factory reset menghapus notification_logs tetapi MEMPERTAHANKAN push_subscriptions dan notification_settings
        config(['pawgress.factory_reset_pin_hash' => Hash::make('445566')]);
        RateLimiter::clear(app(FactoryResetService::class)->rateLimitKey($owner));

        $this->actingAs($owner)
            ->post(route('factory-reset.destroy'), [
                'pin' => '445566',
                'password' => 'ownerpass99',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('home'));

        $this->assertDatabaseCount('notification_logs', 0);
        $this->assertDatabaseHas('push_subscriptions', ['id' => $sub->id, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('notification_settings', [
            'id' => $setting->id,
            'user_id' => $owner->id,
            'agenda' => true,
        ]);
    }
}
