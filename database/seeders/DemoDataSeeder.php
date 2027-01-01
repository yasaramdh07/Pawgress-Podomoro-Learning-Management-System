<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\FocusSession;
use App\Models\GameScore;
use App\Models\GeminiMessage;
use App\Models\Message;
use App\Models\MusicTrack;
use App\Models\NotificationSetting;
use App\Models\PushSubscription;
use App\Models\SavingsActivityLog;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Models\SavingsItem;
use App\Models\SavingsItemShare;
use App\Models\Schedule;
use App\Models\StudyNote;
use App\Models\Task;
use App\Models\User;
use App\Services\Notifications\DueReminderService;
use App\Services\Savings\GoalAgendaSync;
use App\Services\StatsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public string $generatedPassword = '';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoDataSeeder dilarang dijalankan di environment production.');
        }

        $this->generatedPassword = Str::random(14);
        $hashedPassword = Hash::make($this->generatedPassword);

        // Bersihkan akun demo lama (jika dijalankan ulang) tanpa menyentuh akun pribadi lain.
        User::query()->whereIn('username', ['demo_owner', 'demo_partner'])->delete();

        $owner = User::query()->create([
            'name' => 'Raka Pratama',
            'username' => 'demo_owner',
            'password' => $hashedPassword,
            'is_owner' => true,
            'must_change_password' => false,
        ]);

        $partner = User::query()->create([
            'name' => 'Dina Lestari',
            'username' => 'demo_partner',
            'password' => $hashedPassword,
            'is_owner' => false,
            'must_change_password' => false,
        ]);

        $nowJkt = jkt();
        $todayStartUtc = $nowJkt->copy()->startOfDay()->utc();

        $partnerTask = $this->seedTasks($owner, $partner, $nowJkt);
        $this->seedSchedules($owner, $partner);
        $this->seedEvents($owner, $partner, $nowJkt);
        [$ownerSession, $partnerSession] = $this->seedFocusSessions($owner, $partner, $nowJkt, $todayStartUtc);
        $this->seedNotes($owner, $partner, $ownerSession, $partnerSession);
        $this->seedMessagesAndAlerts($owner, $partner, $partnerTask, $nowJkt);
        $this->seedAiAndMusic($owner);
        $this->seedGameScores($owner, $partner);
        $this->seedSavings($owner, $partner, $nowJkt);
        $this->seedPushDevicesAndSettings($owner, $partner);

        $stats = app(StatsService::class);
        $stats->recalculateAllForUser($owner);
        $stats->recalculateAllForUser($partner);

        $this->command?->info('Demo data siap (non-production).');
        $this->command?->line('Akun Demo 1 (Owner)   : username = demo_owner');
        $this->command?->line('Akun Demo 2 (Pasangan): username = demo_partner');
        $this->command?->line('Password sementara    : ' . $this->generatedPassword);
    }

    private function seedTasks(User $owner, User $partner, $nowJkt): Task
    {
        Task::query()->create([
            'user_id' => $owner->id,
            'title' => 'Review materi Basis Data Bab 5 (Normalisasi BCNF)',
            'description' => 'Normalisasi 3NF dan BCNF beserta latihan dekomposisi untuk kuis besok.',
            'deadline' => $nowJkt->copy()->setTime(20, 0)->utc(),
            'priority' => 'high',
            'status' => 'doing',
            'is_private' => false,
        ]);

        Task::query()->create([
            'user_id' => $owner->id,
            'title' => 'Rapikan slide asistensi Praktikum Pemrograman Web',
            'deadline' => $nowJkt->copy()->addDays(2)->setTime(16, 0)->utc(),
            'priority' => 'medium',
            'status' => 'todo',
            'is_private' => false,
        ]);

        Task::query()->create([
            'user_id' => $owner->id,
            'title' => 'Siapkan hadiah kecil kelulusan seminar Dina',
            'deadline' => $nowJkt->copy()->addDays(5)->setTime(19, 0)->utc(),
            'priority' => 'high',
            'status' => 'todo',
            'is_private' => true,
        ]);

        Task::query()->create([
            'user_id' => $owner->id,
            'title' => 'Kumpulkan ringkasan jurnal Sistem Terdistribusi',
            'deadline' => $nowJkt->copy()->subDay()->setTime(23, 59)->utc(),
            'priority' => 'high',
            'status' => 'todo',
            'is_private' => false,
        ]);

        Task::query()->create([
            'user_id' => $owner->id,
            'title' => 'Selesaikan latihan query SQL Join & Subquery',
            'deadline' => $nowJkt->copy()->setTime(11, 0)->utc(),
            'priority' => 'medium',
            'status' => 'done',
            'is_private' => false,
            'completed_at' => $nowJkt->copy()->subHours(2)->utc(),
            'xp_awarded_at' => $nowJkt->copy()->subHours(2)->utc(),
        ]);

        $partnerTask = Task::query()->create([
            'user_id' => $partner->id,
            'title' => 'Ringkas Bab 3 Psikologi Kognitif (Working Memory)',
            'deadline' => $nowJkt->copy()->setTime(21, 0)->utc(),
            'priority' => 'medium',
            'status' => 'todo',
            'is_private' => false,
        ]);

        Task::query()->create([
            'user_id' => $partner->id,
            'title' => 'Catatan refleksi pribadi minggu ini',
            'priority' => 'low',
            'status' => 'todo',
            'is_private' => true,
        ]);

        return $partnerTask;
    }

    private function seedSchedules(User $owner, User $partner): void
    {
        $todayIso = (int) jkt()->dayOfWeekIso;

        $ownerSchedules = [
            ['title' => 'Kuliah Basis Data Lanjut', 'type' => 'class', 'day' => $todayIso, 'start' => '08:00', 'end' => '10:30'],
            ['title' => 'Asistensi Pemrograman Web', 'type' => 'teaching', 'day' => ($todayIso % 7) + 1, 'start' => '13:00', 'end' => '15:00'],
            ['title' => 'Sesi Belajar Mandiri', 'type' => 'study', 'day' => (($todayIso + 1) % 7) + 1, 'start' => '19:30', 'end' => '21:00'],
            ['title' => 'Kuliah Jaringan Komputer', 'type' => 'class', 'day' => (($todayIso + 2) % 7) + 1, 'start' => '09:30', 'end' => '11:30'],
            ['title' => 'Diskusi Proyek Akhir', 'type' => 'study', 'day' => (($todayIso + 3) % 7) + 1, 'start' => '15:30', 'end' => '17:00'],
        ];

        foreach ($ownerSchedules as $row) {
            Schedule::query()->create([
                'user_id' => $owner->id,
                'title' => $row['title'],
                'type' => $row['type'],
                'day_of_week' => $row['day'],
                'start_time' => $row['start'],
                'end_time' => $row['end'],
                'is_private' => false,
            ]);
        }

        Schedule::query()->create([
            'user_id' => $partner->id,
            'title' => 'Seminar Riset Kualitatif',
            'type' => 'class',
            'day_of_week' => $todayIso,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'is_private' => false,
        ]);
    }

    private function seedEvents(User $owner, User $partner, $nowJkt): void
    {
        Event::query()->create([
            'user_id' => $owner->id,
            'title' => 'Bimbingan Dosen Wali',
            'date' => $nowJkt->toDateString(),
            'start_time' => '14:00',
            'end_time' => '14:45',
            'notes' => 'Bawa draf rencana studi semester depan.',
            'is_private' => false,
            'is_shared' => false,
        ]);

        Event::query()->create([
            'user_id' => $owner->id,
            'updated_by' => $partner->id,
            'title' => 'Review Kuis & Belajar Bareng di Kafe Perpus',
            'date' => $nowJkt->toDateString(),
            'start_time' => '16:30',
            'end_time' => '18:00',
            'notes' => 'Bawa laptop, charger, dan catatan normalisasi.',
            'is_private' => false,
            'is_shared' => true,
            'lock_version' => 1,
        ]);

        Event::query()->create([
            'user_id' => $partner->id,
            'updated_by' => $partner->id,
            'title' => 'Simulasi Presentasi Seminar Proposal',
            'date' => $nowJkt->copy()->addDay()->toDateString(),
            'start_time' => '15:30',
            'end_time' => '17:00',
            'notes' => 'Latihan tanya-jawab 15 menit.',
            'is_private' => false,
            'is_shared' => true,
            'lock_version' => 0,
        ]);
    }

    private function seedFocusSessions(User $owner, User $partner, $nowJkt, $todayStartUtc): array
    {
        $ownerSessions = [];

        // 5 hari beruntun termasuk hari ini -> streak 5 hari dan bonus XP aktif
        foreach ([4, 3, 2, 1, 0] as $daysAgo) {
            $dayStart = $nowJkt->copy()->subDays($daysAgo)->setTime(19, 0)->utc();
            $minutes = $daysAgo === 0 ? 75 : 50;

            $ownerSessions[] = FocusSession::query()->create([
                'user_id' => $owner->id,
                'subject' => $daysAgo % 2 === 0 ? 'Basis Data' : 'Pemrograman Web',
                'planned_focus_min' => 25,
                'planned_break_min' => 5,
                'long_break_min' => 15,
                'cycles_target' => 2,
                'cycles_done' => 2,
                'status' => 'completed',
                'phase' => 'focus',
                'actual_focus_sec' => $minutes * 60,
                'started_at' => $dayStart,
                'ended_at' => $dayStart->copy()->addMinutes($minutes),
                'xp_earned' => $minutes,
            ]);
        }

        $partnerSessions = [];
        foreach ([2, 1, 0] as $daysAgo) {
            $dayStart = $nowJkt->copy()->subDays($daysAgo)->setTime(16, 0)->utc();
            $minutes = $daysAgo === 0 ? 60 : 50;

            $partnerSessions[] = FocusSession::query()->create([
                'user_id' => $partner->id,
                'subject' => 'Psikologi Kognitif',
                'planned_focus_min' => 50,
                'planned_break_min' => 10,
                'long_break_min' => 20,
                'cycles_target' => 2,
                'cycles_done' => 2,
                'status' => 'completed',
                'phase' => 'focus',
                'actual_focus_sec' => $minutes * 60,
                'started_at' => $dayStart,
                'ended_at' => $dayStart->copy()->addMinutes($minutes),
                'xp_earned' => $minutes,
            ]);
        }

        return [end($ownerSessions), end($partnerSessions)];
    }

    private function seedNotes(User $owner, User $partner, ?FocusSession $ownerSession, ?FocusSession $partnerSession): void
    {
        StudyNote::query()->create([
            'user_id' => $owner->id,
            'session_id' => $ownerSession?->id,
            'subject' => 'Basis Data',
            'material' => 'Normalisasi 3NF dan BCNF',
            'progress_percent' => 85,
            'content' => "Poin inti normalisasi:\n- 3NF memastikan setiap atribut non-kunci tidak bergantung transitif pada primary key.\n- BCNF lebih ketat: untuk setiap ketergantungan fungsional X -> Y yang non-trivial, X wajib berupa superkey.\n- Latih 3 soal dekomposisi lossless-join sebelum kuis besok.",
            'is_private' => false,
        ]);

        StudyNote::query()->create([
            'user_id' => $owner->id,
            'subject' => 'Pemrograman Web',
            'material' => 'Keamanan Session, CSRF, & Web Push VAPID',
            'progress_percent' => 100,
            'content' => "- Cookie sesi wajib memakai HttpOnly, SameSite=Lax, dan Secure di HTTPS.\n- Endpoint Web Push harus divalidasi terhadap daftar domain push service resmi untuk mencegah SSRF.\n- Service worker tidak pernah menyimpan halaman berisi data pengguna di Cache Storage.",
            'is_private' => false,
        ]);

        StudyNote::query()->create([
            'user_id' => $partner->id,
            'session_id' => $partnerSession?->id,
            'subject' => 'Psikologi Kognitif',
            'material' => 'Working Memory Model (Baddeley & Hitch)',
            'progress_percent' => 75,
            'content' => "Empat komponen utama:\n1. Central executive (pengendali atensi)\n2. Phonological loop (informasi verbal/auditori)\n3. Visuospatial sketchpad (visual & spasial)\n4. Episodic buffer (integrasi ke memori jangka panjang)",
            'is_private' => false,
        ]);
    }

    private function seedMessagesAndAlerts(User $owner, User $partner, Task $partnerTask, $nowJkt): void
    {
        Message::query()->create([
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'kind' => Message::KIND_MESSAGE,
            'body' => 'Semangat belajar hari ini ya! Aku barusan beresin catatan Normalisasi BCNF.',
            'read_at' => $nowJkt->copy()->subMinutes(45)->utc(),
            'created_at' => $nowJkt->copy()->subMinutes(50)->utc(),
        ]);

        Message::query()->create([
            'sender_id' => $partner->id,
            'receiver_id' => $owner->id,
            'kind' => Message::KIND_MESSAGE,
            'body' => 'Keren banget! Aku juga udah 60 menit fokus Psikologi Kognitif nih.',
            'read_at' => $nowJkt->copy()->subMinutes(30)->utc(),
            'created_at' => $nowJkt->copy()->subMinutes(35)->utc(),
        ]);

        Message::query()->create([
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'kind' => Message::KIND_MESSAGE,
            'body' => 'Sore nanti jadi belajar bareng jam 16.30 di kafe perpus kan?',
            'read_at' => $nowJkt->copy()->subMinutes(15)->utc(),
            'created_at' => $nowJkt->copy()->subMinutes(18)->utc(),
        ]);

        Message::query()->create([
            'sender_id' => $partner->id,
            'receiver_id' => $owner->id,
            'kind' => Message::KIND_MESSAGE,
            'body' => 'Jadi dong! Jangan lupa minum air putih dulu sebelum lanjut sesi berikutnya ya.',
            'read_at' => null,
            'created_at' => $nowJkt->copy()->subMinutes(5)->utc(),
        ]);

        // Riwayat Alert Pasangan (sudah dilihat & dibalas agar tidak menghalangi halaman utama)
        Message::query()->create([
            'sender_id' => $partner->id,
            'receiver_id' => $owner->id,
            'kind' => Message::KIND_ALERT,
            'alert_type' => Message::ALERT_ENCOURAGE,
            'body' => 'Semangat ngerjain slide asistensinya Raka! Kamu pasti bisa!',
            'shown_at' => $nowJkt->copy()->subHours(2)->utc(),
            'reply_code' => 'thanks',
            'read_at' => $nowJkt->copy()->subHour()->utc(),
        ]);

        Message::query()->create([
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'kind' => Message::KIND_ALERT,
            'alert_type' => Message::ALERT_REMIND,
            'task_id' => $partnerTask->id,
            'body' => 'Jangan lupa ringkasan Bab 3 malam ini jam 21.00 ya!',
            'shown_at' => $nowJkt->copy()->subHour()->utc(),
            'reply_code' => 'ok',
            'read_at' => $nowJkt->copy()->subMinutes(40)->utc(),
        ]);
    }

    private function seedAiAndMusic(User $owner): void
    {
        GeminiMessage::query()->create([
            'user_id' => $owner->id,
            'role' => GeminiMessage::ROLE_USER,
            'content' => 'Wabul, dari daftar tugasku hari ini, mana yang sebaiknya aku kerjakan duluan sore ini?',
        ]);

        GeminiMessage::query()->create([
            'user_id' => $owner->id,
            'role' => GeminiMessage::ROLE_MODEL,
            'content' => "Meow! Kalau dilihat dari jadwal dan deadline kamu hari ini:\n\n1. Bereskan dulu \"Kumpulkan ringkasan jurnal Sistem Terdistribusi\" karena sudah lewat deadline kemarin.\n2. Lanjutkan 1 sesi fokus (25 menit) untuk \"Review materi Basis Data Bab 5\" sebelum jam 20.00 WIB.\n3. Setelah belajar bareng jam 16.30 bersama Dina, kamu tinggal cek ulang latihan soal BCNF.\n\nYuk mulai 1 sesi fokus dulu, aku temenin!",
        ]);

        $tracks = [
            ['title' => 'Lofi Hip Hop Radio - Beats to Relax/Study', 'url' => 'https://www.youtube.com/watch?v=jfKfPfyJRdk', 'id' => 'jfKfPfyJRdk', 'pos' => 1],
            ['title' => 'Pixel Chiptune Cozy Study Mix', 'url' => 'https://www.youtube.com/watch?v=5yx6BWlEVcY', 'id' => '5yx6BWlEVcY', 'pos' => 2],
        ];

        foreach ($tracks as $track) {
            MusicTrack::query()->create([
                'user_id' => $owner->id,
                'title' => $track['title'],
                'youtube_url' => $track['url'],
                'youtube_id' => $track['id'],
                'kind' => MusicTrack::KIND_VIDEO,
                'position' => $track['pos'],
            ]);
        }
    }

    private function seedGameScores(User $owner, User $partner): void
    {
        GameScore::query()->create([
            'user_id' => $owner->id,
            'game' => GameScore::GAME_TUMPUK_WABUL,
            'score' => 42,
            'created_at' => now()->subHours(5),
        ]);
        GameScore::query()->create([
            'user_id' => $partner->id,
            'game' => GameScore::GAME_TUMPUK_WABUL,
            'score' => 38,
            'created_at' => now()->subHours(4),
        ]);

        GameScore::query()->create([
            'user_id' => $owner->id,
            'game' => GameScore::GAME_WABUL_RUN,
            'score' => 640,
            'created_at' => now()->subHours(3),
        ]);
        GameScore::query()->create([
            'user_id' => $partner->id,
            'game' => GameScore::GAME_WABUL_RUN,
            'score' => 715,
            'created_at' => now()->subHours(2),
        ]);
    }

    private function seedSavings(User $owner, User $partner, $nowJkt): void
    {
        $goal = SavingsGoal::query()->create([
            'created_by' => $owner->id,
            'title' => 'Liburan Semester ke Yogyakarta',
            'category' => SavingsGoal::CATEGORY_TRIP,
            'note' => 'Jalan-jalan akhir semester setelah UAS selesai.',
            'activity_date' => $nowJkt->copy()->addDays(45)->toDateString(),
            'deadline' => $nowJkt->copy()->addDays(35)->toDateString(),
            'status' => SavingsGoal::STATUS_ACTIVE,
            'lock_version' => 1,
        ]);

        $itemsData = [
            ['name' => 'Tiket Kereta Eksekutif PP', 'est' => 900_000, 'act' => 880_000, 'p1' => 50, 'p2' => 50],
            ['name' => 'Penginapan 2 Malam dekat Malioboro', 'est' => 800_000, 'act' => null, 'p1' => 60, 'p2' => 40],
            ['name' => 'Kuliner & Kafe Belajar', 'est' => 500_000, 'act' => null, 'p1' => 50, 'p2' => 50],
            ['name' => 'Tiket Museum & Candi Prambanan', 'est' => 300_000, 'act' => null, 'p1' => 50, 'p2' => 50],
        ];

        foreach ($itemsData as $row) {
            $item = SavingsItem::query()->create([
                'goal_id' => $goal->id,
                'name' => $row['name'],
                'estimated_amount' => $row['est'],
                'actual_amount' => $row['act'],
                'lock_version' => 0,
            ]);

            SavingsItemShare::query()->create([
                'item_id' => $item->id,
                'user_id' => $owner->id,
                'percent' => $row['p1'],
            ]);
            SavingsItemShare::query()->create([
                'item_id' => $item->id,
                'user_id' => $partner->id,
                'percent' => $row['p2'],
            ]);
        }

        $contribs = [
            ['user' => $owner, 'by' => $owner, 'amount' => 400_000, 'days_ago' => 14, 'note' => 'Setoran awal dari honor asistensi'],
            ['user' => $partner, 'by' => $partner, 'amount' => 350_000, 'days_ago' => 12, 'note' => 'Sisihan uang saku minggu ke-1'],
            ['user' => $owner, 'by' => $owner, 'amount' => 350_000, 'days_ago' => 7, 'note' => 'Tabungan minggu ke-2'],
            ['user' => $partner, 'by' => $partner, 'amount' => 300_000, 'days_ago' => 4, 'note' => 'Tabungan minggu ke-2'],
            ['user' => $owner, 'by' => $partner, 'amount' => 250_000, 'days_ago' => 1, 'note' => 'Bonus proyek freelance kecil'],
        ];

        foreach ($contribs as $c) {
            $created = SavingsContribution::query()->create([
                'goal_id' => $goal->id,
                'user_id' => $c['user']->id,
                'created_by' => $c['by']->id,
                'amount' => $c['amount'],
                'contributed_on' => $nowJkt->copy()->subDays($c['days_ago'])->toDateString(),
                'note' => $c['note'],
                'lock_version' => 0,
            ]);

            SavingsActivityLog::query()->create([
                'goal_id' => $goal->id,
                'user_id' => $c['by']->id,
                'action' => 'contribution.created',
                'subject_type' => 'contribution',
                'subject_id' => $created->id,
                'summary' => $c['by']->name . ' mencatat setoran ' . $c['user']->name . ' sebesar Rp' . number_format($c['amount'], 0, ',', '.'),
                'created_at' => $nowJkt->copy()->subDays($c['days_ago'])->utc(),
            ]);
        }

        app(GoalAgendaSync::class)->sync($goal, $owner);
    }

    private function seedPushDevicesAndSettings(User $owner, User $partner): void
    {
        NotificationSetting::forUser($owner)->update([
            'agenda' => true,
            'deadline_morning' => true,
        ]);
        NotificationSetting::forUser($partner);

        $devices = [
            [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/demo-android-pixel-raka',
                'ua' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) Chrome/131.0.0.0 Mobile Safari/537.36',
                'label' => 'Chrome di Android',
                'mins_ago' => 12,
            ],
            [
                'endpoint' => 'https://wns2-sg2p.notify.windows.com/w/?token=demo-edge-laptop-raka',
                'ua' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0',
                'label' => 'Edge di Windows',
                'mins_ago' => 45,
            ],
        ];

        foreach ($devices as $dev) {
            PushSubscription::query()->create([
                'user_id' => $owner->id,
                'endpoint' => $dev['endpoint'],
                'endpoint_hash' => PushSubscription::hashEndpoint($dev['endpoint']),
                'p256dh' => rtrim(strtr(base64_encode("\x04" . random_bytes(64)), '+/', '-_'), '='),
                'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
                'content_encoding' => 'aes128gcm',
                'user_agent' => $dev['ua'],
                'label' => $dev['label'],
                'last_used_at' => now()->subMinutes($dev['mins_ago']),
                'failed_count' => 0,
            ]);
        }

        app(DueReminderService::class)->recordHeartbeat(now()->subMinute());
    }
}
