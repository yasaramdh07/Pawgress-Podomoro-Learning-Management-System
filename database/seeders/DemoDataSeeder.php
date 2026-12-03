<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\FocusSession;
use App\Models\Message;
use App\Models\Schedule;
use App\Models\StudyNote;
use App\Models\Task;
use App\Models\User;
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

        $this->seedTasks($owner, $partner, $nowJkt);
        $this->seedSchedules($owner, $partner);
        $this->seedEvents($owner, $partner, $nowJkt);
        [$ownerSession, $partnerSession] = $this->seedFocusSessions($owner, $partner, $nowJkt, $todayStartUtc);
        $this->seedNotes($owner, $partner, $ownerSession, $partnerSession);
        $this->seedMessages($owner, $partner, $nowJkt);

        $stats = app(StatsService::class);
        $stats->recalculateAllForUser($owner);
        $stats->recalculateAllForUser($partner);

        $this->command?->info('Demo data siap (non-production).');
        $this->command?->line('Akun Demo 1 (Owner)   : username = demo_owner');
        $this->command?->line('Akun Demo 2 (Pasangan): username = demo_partner');
        $this->command?->line('Password sementara    : ' . $this->generatedPassword);
    }

    private function seedTasks(User $owner, User $partner, $nowJkt): void
    {
        Task::query()->create([
            'user_id' => $owner->id,
            'title' => 'Review materi Basis Data Bab 5',
            'description' => 'Normalisasi 3NF dan BCNF untuk kuis besok.',
            'deadline' => $nowJkt->copy()->setTime(20, 0)->utc(),
            'priority' => 'high',
            'status' => 'doing',
            'is_private' => false,
        ]);

        Task::query()->create([
            'user_id' => $owner->id,
            'title' => 'Rapikan slide asistensi Praktikum Web',
            'deadline' => $nowJkt->copy()->addDays(2)->setTime(16, 0)->utc(),
            'priority' => 'medium',
            'status' => 'todo',
            'is_private' => false,
        ]);

        Task::query()->create([
            'user_id' => $owner->id,
            'title' => 'Siapkan kejutan ulang tahun Dina',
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
            'title' => 'Selesaikan latihan SQL Join',
            'deadline' => $nowJkt->copy()->setTime(11, 0)->utc(),
            'priority' => 'medium',
            'status' => 'done',
            'is_private' => false,
            'completed_at' => $nowJkt->copy()->subHours(2)->utc(),
            'xp_awarded_at' => $nowJkt->copy()->subHours(2)->utc(),
        ]);

        Task::query()->create([
            'user_id' => $partner->id,
            'title' => 'Ringkas Bab 3 Psikologi Kognitif',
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
    }

    private function seedSchedules(User $owner, User $partner): void
    {
        $ownerSchedules = [
            ['title' => 'Kuliah Basis Data Lanjut', 'type' => 'class', 'day' => 1, 'start' => '08:00', 'end' => '10:30'],
            ['title' => 'Asistensi Pemrograman Web', 'type' => 'teaching', 'day' => 2, 'start' => '13:00', 'end' => '15:00'],
            ['title' => 'Sesi Belajar Mandiri', 'type' => 'study', 'day' => 3, 'start' => '19:30', 'end' => '21:00'],
            ['title' => 'Kuliah Jaringan Komputer', 'type' => 'class', 'day' => 4, 'start' => '09:30', 'end' => '11:30'],
            ['title' => 'Diskusi Proyek Akhir', 'type' => 'study', 'day' => 5, 'start' => '15:30', 'end' => '17:00'],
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
            'day_of_week' => (int) jkt()->dayOfWeekIso,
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
            'notes' => 'Bawa draf rencana KRS semester depan.',
            'is_private' => false,
        ]);

        Event::query()->create([
            'user_id' => $partner->id,
            'title' => 'Belajar bareng di perpustakaan',
            'date' => $nowJkt->copy()->addDay()->toDateString(),
            'start_time' => '16:00',
            'end_time' => '18:00',
            'notes' => 'Bawa charger dan headset.',
            'is_private' => false,
        ]);
    }

    private function seedFocusSessions(User $owner, User $partner, $nowJkt, $todayStartUtc): array
    {
        $ownerSessions = [];

        // 4 hari beruntun termasuk hari ini -> streak 4 hari dan bonus XP aktif
        foreach ([3, 2, 1, 0] as $daysAgo) {
            $dayStart = $nowJkt->copy()->subDays($daysAgo)->setTime(19, 0)->utc();
            $minutes = $daysAgo === 0 ? 50 : 25;

            $ownerSessions[] = FocusSession::query()->create([
                'user_id' => $owner->id,
                'subject' => $daysAgo % 2 === 0 ? 'Basis Data' : 'Pemrograman Web',
                'planned_focus_min' => $minutes,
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

        $partnerSession = FocusSession::query()->create([
            'user_id' => $partner->id,
            'subject' => 'Psikologi Kognitif',
            'planned_focus_min' => 50,
            'planned_break_min' => 10,
            'long_break_min' => 20,
            'cycles_target' => 2,
            'cycles_done' => 2,
            'status' => 'completed',
            'phase' => 'focus',
            'actual_focus_sec' => 50 * 60,
            'started_at' => $todayStartUtc->copy()->addHours(9),
            'ended_at' => $todayStartUtc->copy()->addHours(9)->addMinutes(50),
            'xp_earned' => 50,
        ]);

        return [end($ownerSessions), $partnerSession];
    }

    private function seedNotes(User $owner, User $partner, ?FocusSession $ownerSession, ?FocusSession $partnerSession): void
    {
        StudyNote::query()->create([
            'user_id' => $owner->id,
            'session_id' => $ownerSession?->id,
            'subject' => 'Basis Data',
            'material' => 'Normalisasi 3NF dan BCNF',
            'progress_percent' => 80,
            'content' => "Poin penting hari ini:\n- Pastikan tidak ada ketergantungan transitif di 3NF.\n- BCNF menuntut setiap determinan adalah candidate key.\n- Latih 3 soal dekomposisi sebelum kuis.",
            'is_private' => false,
        ]);

        StudyNote::query()->create([
            'user_id' => $owner->id,
            'subject' => 'Pemrograman Web',
            'material' => 'Keamanan Session & CSRF',
            'progress_percent' => 100,
            'content' => "Cookie sesi production wajib memakai flag HttpOnly, SameSite=Lax, dan Secure di HTTPS.\nJangan lupa verifikasi token CSRF pada setiap aksi ubah data.",
            'is_private' => false,
        ]);

        StudyNote::query()->create([
            'user_id' => $partner->id,
            'session_id' => $partnerSession?->id,
            'subject' => 'Psikologi Kognitif',
            'material' => 'Working Memory Model',
            'progress_percent' => 65,
            'content' => "Komponen Baddeley:\n1. Central executive\n2. Phonological loop\n3. Visuospatial sketchpad\n4. Episodic buffer",
            'is_private' => false,
        ]);
    }

    private function seedMessages(User $owner, User $partner, $nowJkt): void
    {
        Message::query()->create([
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'body' => 'Semangat belajar hari ini ya! Aku habis selesaikan dua siklus Basis Data.',
            'read_at' => $nowJkt->copy()->subMinutes(15)->utc(),
        ]);

        Message::query()->create([
            'sender_id' => $partner->id,
            'receiver_id' => $owner->id,
            'body' => 'Mantap! Nanti sore kita lanjut review bareng sebentar yuk.',
            'read_at' => null,
        ]);
    }
}
