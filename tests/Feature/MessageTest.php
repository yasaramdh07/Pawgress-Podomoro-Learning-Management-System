<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\User;
use App\Services\MessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_users_can_exchange_messages_with_unread_badge_typing_and_read_receipt(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);

        $this->actingAs($owner)
            ->post('/messages', ['body' => 'Semangat belajar hari ini!'])
            ->assertRedirect(route('messages.index'));

        $message = Message::firstOrFail();
        $this->assertSame($owner->id, $message->sender_id);
        $this->assertSame($partner->id, $message->receiver_id);
        $this->assertNull($message->read_at);

        // Sender sees "Terkirim"
        $this->actingAs($owner)
            ->get('/messages')
            ->assertOk()
            ->assertSee('Semangat belajar hari ini!')
            ->assertSee('Terkirim');

        // Receiver sees unread badge in nav & JSON polling endpoint
        $this->actingAs($partner)
            ->getJson('/messages/unread-count')
            ->assertOk()
            ->assertJson(['unread_count' => 1]);

        // Unread message renders with RPG typing effect
        $this->actingAs($partner)
            ->get('/messages')
            ->assertOk()
            ->assertSee('Semangat belajar hari ini!')
            ->assertSee('data-px-type="1"', false)
            ->assertSee('data-px-has-unread="1"', false);

        // Marking read updates read_at and resets unread count
        $this->actingAs($partner)
            ->postJson('/messages/read')
            ->assertOk()
            ->assertJson(['marked' => 1, 'unread_count' => 0]);

        $this->assertNotNull($message->fresh()->read_at);

        // After being read, sender sees "Dibaca" and receiver sees history without typing effect
        $this->actingAs($owner)
            ->get('/messages')
            ->assertOk()
            ->assertSee('Dibaca');

        $this->actingAs($partner)
            ->get('/messages')
            ->assertOk()
            ->assertSee('data-px-type="0"', false)
            ->assertDontSee('data-px-type="1"', false);
    }

    public function test_only_sender_or_receiver_can_view_and_only_sender_can_soft_delete(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();
        $outsider = User::factory()->create();

        $message = Message::factory()->create([
            'sender_id' => $owner->id,
            'receiver_id' => $partner->id,
            'body' => 'Pesan penting berdua',
        ]);

        // Sender and receiver can view; outsider gets 403
        $this->actingAs($owner)->getJson("/messages/{$message->id}")->assertOk();
        $this->actingAs($partner)->getJson("/messages/{$message->id}")->assertOk();
        $this->actingAs($outsider)->getJson("/messages/{$message->id}")->assertForbidden();

        // Receiver and outsider cannot delete
        $this->actingAs($partner)->delete("/messages/{$message->id}")->assertForbidden();
        $this->actingAs($outsider)->delete("/messages/{$message->id}")->assertForbidden();
        $this->assertNull($message->fresh()->deleted_at);

        // Sender soft-deletes; receiver sees "Pesan dihapus"
        $this->actingAs($owner)
            ->delete("/messages/{$message->id}")
            ->assertRedirect(route('messages.index'));

        $this->assertSoftDeleted('messages', ['id' => $message->id]);

        $this->actingAs($partner)
            ->get('/messages')
            ->assertOk()
            ->assertSee('Pesan dihapus')
            ->assertDontSee('Pesan penting berdua');
    }

    public function test_message_enforces_500_char_limit_and_escapes_html_output(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        $this->actingAs($owner)
            ->from('/messages')
            ->post('/messages', ['body' => str_repeat('a', 501)])
            ->assertRedirect('/messages')
            ->assertSessionHasErrors('body');

        $exact500 = str_repeat('a', 500);
        $this->actingAs($owner)
            ->post('/messages', ['body' => $exact500])
            ->assertRedirect(route('messages.index'));

        $this->actingAs($owner)
            ->post('/messages', ['body' => '<script>alert("xss")</script>'])
            ->assertRedirect(route('messages.index'));

        $this->actingAs($partner)
            ->get('/messages')
            ->assertOk()
            ->assertDontSee('<script>alert', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_sending_messages_is_rate_limited_to_30_per_minute(): void
    {
        $owner = User::factory()->owner()->create();
        User::factory()->create();

        $service = app(MessageService::class);
        RateLimiter::clear($service->rateLimitKey($owner));

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($owner)
                ->post('/messages', ['body' => "Pesan ke {$i}"])
                ->assertRedirect(route('messages.index'));
        }

        $this->actingAs($owner)
            ->from('/messages')
            ->post('/messages', ['body' => 'Pesan ke 31'])
            ->assertRedirect('/messages')
            ->assertSessionHasErrors('body');
    }
}
