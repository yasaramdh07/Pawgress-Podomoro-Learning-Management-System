<?php

namespace Tests\Feature;

use App\Models\FocusSession;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use App\Services\AlertService;
use App\Services\FactoryResetService;
use App\Services\MessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_valid_encourage_and_remind_alerts_and_reject_invalid_inputs_or_tasks(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);

        $validTask = Task::factory()->create([
            'user_id' => $partner->id,
            'title' => 'Laporan Algoritma',
            'is_private' => false,
            'status' => Task::STATUS_TODO,
        ]);

        $privatePartnerTask = Task::factory()->private()->create([
            'user_id' => $partner->id,
            'title' => 'Catatan Pribadi',
            'status' => Task::STATUS_TODO,
        ]);

        $donePartnerTask = Task::factory()->create([
            'user_id' => $partner->id,
            'title' => 'Sudah Selesai',
            'is_private' => false,
            'status' => Task::STATUS_DONE,
        ]);

        $senderOwnTask = Task::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Tugas Pengirim Sendiri',
            'is_private' => false,
            'status' => Task::STATUS_TODO,
        ]);

        // Valid encourage alert
        $this->actingAs($owner)
            ->post(route('alerts.store'), [
                'alert_type' => Message::ALERT_ENCOURAGE,
                'body' => 'Semangat ya belajar malam ini!',
            ])
            ->assertRedirect();

        // Valid remind alert with partner's non-private incomplete task
        $this->actingAs($owner)
            ->post(route('alerts.store'), [
                'alert_type' => Message::ALERT_REMIND,
                'body' => 'Jangan lupa beresin laporan ya.',
                'task_id' => $validTask->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('messages', [
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'kind' => Message::KIND_ALERT,
            'alert_type' => Message::ALERT_REMIND,
            'task_id' => $validTask->id,
        ]);

        // Reject >200 chars, invalid type, task on encourage, private/done/own task
        $this->actingAs($owner)
            ->from(route('alerts.index'))
            ->post(route('alerts.store'), [
                'alert_type' => Message::ALERT_ENCOURAGE,
                'body' => str_repeat('x', 201),
            ])
            ->assertRedirect(route('alerts.index'))
            ->assertSessionHasErrors('body', null, 'alert');

        $this->actingAs($owner)
            ->from(route('alerts.index'))
            ->post(route('alerts.store'), [
                'alert_type' => 'invalid',
                'body' => 'Halo',
            ])
            ->assertSessionHasErrors('alert_type', null, 'alert');

        $this->actingAs($owner)
            ->from(route('alerts.index'))
            ->post(route('alerts.store'), [
                'alert_type' => Message::ALERT_ENCOURAGE,
                'body' => 'Coba tautkan',
                'task_id' => $validTask->id,
            ])
            ->assertSessionHasErrors('task_id', null, 'alert');

        foreach ([$privatePartnerTask, $donePartnerTask, $senderOwnTask] as $invalidTask) {
            $this->actingAs($owner)
                ->from(route('alerts.index'))
                ->post(route('alerts.store'), [
                    'alert_type' => Message::ALERT_REMIND,
                    'body' => 'Coba tugas tidak sah',
                    'task_id' => $invalidTask->id,
                ])
                ->assertSessionHasErrors('task_id', null, 'alert');
        }
    }

    public function test_sending_alerts_is_rate_limited_to_5_per_hour(): void
    {
        $owner = User::factory()->owner()->create();
        User::factory()->create();

        $service = app(AlertService::class);
        RateLimiter::clear($service->rateLimitKey($owner));

        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($owner)
                ->post(route('alerts.store'), [
                    'alert_type' => Message::ALERT_ENCOURAGE,
                    'body' => "Semangat ke-{$i}",
                ])
                ->assertRedirect();
        }

        $this->actingAs($owner)
            ->from(route('alerts.index'))
            ->post(route('alerts.store'), [
                'alert_type' => Message::ALERT_ENCOURAGE,
                'body' => 'Semangat ke-6',
            ])
            ->assertRedirect(route('alerts.index'))
            ->assertSessionHasErrors([
                'body' => 'Kamu sudah kirim 5 alert dalam sejam. Coba lagi nanti.',
            ], null, 'alert');
    }

    public function test_claim_pending_renders_once_and_limits_to_3_newest_alerts(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);

        $alerts = [];
        for ($i = 1; $i <= 4; $i++) {
            $alerts[] = Message::factory()->alert(Message::ALERT_ENCOURAGE)->create([
                'sender_id' => $owner->id,
                'receiver_id' => $partner->id,
                'body' => "Alert pesan ke-{$i}",
            ]);
        }

        // First page render claims pending alerts via layout view composer (max 3 newest)
        $response = $this->actingAs($partner)->get(route('home'));
        $response->assertOk()
            ->assertSee('data-turbo-temporary', false)
            ->assertSee('role="alertdialog"', false)
            ->assertDontSee('Alert pesan ke-1')
            ->assertSee('Alert pesan ke-2')
            ->assertSee('Alert pesan ke-3')
            ->assertSee('Alert pesan ke-4');

        // All 4 alerts now have shown_at marked in DB
        foreach ($alerts as $alert) {
            $this->assertNotNull($alert->fresh()->shown_at);
        }

        // Reloading page or hitting /alerts/pending returns zero alerts
        $this->actingAs($partner)
            ->get(route('home'))
            ->assertOk()
            ->assertSee("data-px-alert-queue='[]'", false);

        $this->actingAs($partner)
            ->getJson(route('alerts.pending'))
            ->assertOk()
            ->assertExactJson(['alerts' => []]);

        // Excess alert #1 still appears in alert history
        $this->actingAs($partner)
            ->get(route('alerts.index', ['tab' => 'received']))
            ->assertOk()
            ->assertSee('Alert pesan ke-1')
            ->assertSee('Dilihat');
    }

    public function test_alerts_are_held_during_running_or_paused_focus_phase_and_released_on_break_or_stop(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        $alert = Message::factory()->alert(Message::ALERT_REMIND)->create([
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'body' => 'Istirahat sebentar habis ini ya!',
        ]);

        $session = FocusSession::query()->create([
            'user_id' => $partner->id,
            'phase' => FocusSession::PHASE_FOCUS,
            'planned_focus_min' => 25,
            'planned_break_min' => 5,
            'long_break_min' => 15,
            'cycles_target' => 4,
            'cycles_done' => 0,
            'started_at' => now(),
            'phase_started_at' => now(),
            'phase_ends_at' => now()->addMinutes(25),
            'status' => FocusSession::STATUS_ACTIVE,
        ]);

        // Running focus -> held back
        $this->actingAs($partner)
            ->getJson(route('alerts.pending'))
            ->assertOk()
            ->assertExactJson(['alerts' => []]);
        $this->assertNull($alert->fresh()->shown_at);

        // Paused focus -> STILL held back
        $session->update([
            'paused_remaining_sec' => 900,
        ]);

        $this->actingAs($partner)
            ->get(route('timer.index'))
            ->assertOk()
            ->assertSee("data-px-alert-queue='[]'", false);
        $this->assertNull($alert->fresh()->shown_at);

        // Transition to break -> released immediately via /alerts/pending
        $session->update([
            'phase' => FocusSession::PHASE_BREAK,
            'paused_remaining_sec' => null,
            'phase_ends_at' => now()->addMinutes(5),
        ]);

        $this->actingAs($partner)
            ->getJson(route('alerts.pending'))
            ->assertOk()
            ->assertJsonCount(1, 'alerts')
            ->assertJsonPath('alerts.0.body', 'Istirahat sebentar habis ini ya!');

        $this->assertNotNull($alert->fresh()->shown_at);
    }

    public function test_quick_reply_validates_type_allows_only_once_and_enforces_receiver_policy(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();
        $outsider = User::factory()->create();

        $encourage = Message::factory()->alert(Message::ALERT_ENCOURAGE)->create([
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'body' => 'Gas terus!',
        ]);

        $remind = Message::factory()->alert(Message::ALERT_REMIND)->create([
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'body' => 'Kerjakan PR!',
        ]);

        // Sender and outsider get 403
        $this->actingAs($owner)
            ->postJson(route('alerts.reply', $encourage), ['reply_code' => 'thanks'])
            ->assertForbidden();

        $this->actingAs($outsider)
            ->postJson(route('alerts.reply', $encourage), ['reply_code' => 'thanks'])
            ->assertForbidden();

        // Wrong reply_code for encourage (remind code) gets 422
        $this->actingAs($partner)
            ->postJson(route('alerts.reply', $encourage), ['reply_code' => 'ok'])
            ->assertStatus(422);

        // Wrong reply_code for remind (encourage code) gets 422
        $this->actingAs($partner)
            ->postJson(route('alerts.reply', $remind), ['reply_code' => 'thanks'])
            ->assertStatus(422);

        // Valid quick reply succeeds once
        $this->actingAs($partner)
            ->postJson(route('alerts.reply', $encourage), ['reply_code' => 'thanks'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'reply_code' => 'thanks',
                'reply_label' => 'Makasih!',
            ]);

        $this->assertSame('thanks', $encourage->fresh()->reply_code);

        // Second reply attempt is rejected
        $this->actingAs($partner)
            ->postJson(route('alerts.reply', $encourage), ['reply_code' => 'cheer'])
            ->assertStatus(422);

        // Sender sees unseen reply dot, then sees "Dibalas: Makasih!" on Terkirim tab
        $this->assertTrue(app(AlertService::class)->hasUnseenReplies($owner));

        $this->actingAs($owner)
            ->get(route('alerts.index', ['tab' => 'sent']))
            ->assertOk()
            ->assertSee('Dibalas: Makasih!');

        $this->assertFalse(app(AlertService::class)->hasUnseenReplies($owner));
    }

    public function test_alerts_never_appear_in_regular_messages_or_unread_badge(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        Message::factory()->create([
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'body' => 'Pesan chat biasa',
        ]);

        $alert = Message::factory()->alert(Message::ALERT_ENCOURAGE)->create([
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'body' => 'Isi alert rahasia overlay',
            'shown_at' => now(),
        ]);

        $msgService = app(MessageService::class);
        $this->assertSame(1, $msgService->unreadCountFor($partner));
        $this->assertCount(1, $msgService->conversationFor($partner)['messages']);
        $this->assertSame('Pesan chat biasa', $msgService->conversationFor($partner)['messages']->first()->body);

        $this->actingAs($partner)
            ->getJson(route('messages.unread-count'))
            ->assertOk()
            ->assertJson(['unread_count' => 1]);

        $this->actingAs($partner)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('Pesan chat biasa')
            ->assertDontSee('Isi alert rahasia overlay');

        // Marking regular messages read leaves alert untouched
        $this->actingAs($partner)
            ->postJson(route('messages.read'))
            ->assertOk()
            ->assertJson(['marked' => 1, 'unread_count' => 0]);

        $this->assertNull($alert->fresh()->read_at);
    }

    public function test_url_parameters_cannot_trigger_alert_overlay_and_send_triggers_render_cleanly(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);

        // Even with forged query params, no alert queue is injected
        $this->actingAs($partner)
            ->get('/?alert=1&body=Palsu')
            ->assertOk()
            ->assertSee("data-px-alert-queue='[]'", false)
            ->assertDontSee('Palsu');

        // Send alert triggers visible on home, progress, messages
        foreach ([route('home'), route('progress.index'), route('messages.index'), route('alerts.index')] as $url) {
            $this->actingAs($owner)
                ->get($url)
                ->assertOk()
                ->assertSee('Kirim alert')
                ->assertSee('Riwayat alert');
        }
    }

    public function test_factory_reset_deletes_alerts(): void
    {
        $owner = User::factory()->owner()->create([
            'password' => Hash::make('ownerpass99'),
        ]);
        $partner = User::factory()->create();

        Message::factory()->alert(Message::ALERT_REMIND)->create([
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'body' => 'Alert akan dihapus saat reset',
        ]);

        config(['pawgress.factory_reset_pin_hash' => Hash::make('445566')]);
        RateLimiter::clear(app(FactoryResetService::class)->rateLimitKey($owner));

        $this->actingAs($owner)
            ->post(route('factory-reset.destroy'), [
                'pin' => '445566',
                'password' => 'ownerpass99',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('home'));

        $this->assertSame(0, Message::withTrashed()->count());

        foreach (glob(storage_path('backups/pawgress-*.sqlite')) ?: [] as $file) {
            @unlink($file);
        }
    }
}
