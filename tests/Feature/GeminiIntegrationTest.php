<?php

namespace Tests\Feature;

use App\Models\DailyStat;
use App\Models\Event;
use App\Models\FocusSession;
use App\Models\GeminiMessage;
use App\Models\Schedule;
use App\Models\StudyNote;
use App\Models\Task;
use App\Models\User;
use App\Services\Ai\ContextBuilder;
use App\Services\FactoryResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class GeminiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'pawgress.gemini.api_key' => 'test-secret-gemini-key',
            'pawgress.gemini.model' => 'gemini-test-model',
            'pawgress.gemini.daily_limit' => 25,
            'pawgress.gemini.context_max_chars' => 6000,
        ]);
    }

    public function test_private_items_and_partner_individual_items_are_never_in_gemini_payload_and_key_never_leaks(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);

        // Owner public items (MUST appear in context)
        $publicTask = Task::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Laporan Basis Data Publik',
            'is_private' => false,
            'status' => Task::STATUS_TODO,
        ]);
        Schedule::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Kuliah Jaringan Publik',
            'is_private' => false,
        ]);
        Event::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Asistensi Kampus Publik',
            'date' => jkt_today()->toDateString(),
            'is_private' => false,
        ]);
        StudyNote::factory()->create([
            'user_id' => $owner->id,
            'subject' => 'Jaringan Komputer',
            'material' => 'OSI Layer Publik',
            'content' => 'Ringkasan layer 1 sampai 7.',
            'is_private' => false,
        ]);

        // Owner private items (MUST NEVER appear in context/payload)
        $privateTask = Task::factory()->private()->create([
            'user_id' => $owner->id,
            'title' => 'SECRET_PRIVATE_TASK_OWNER',
            'status' => Task::STATUS_TODO,
        ]);
        Schedule::factory()->private()->create([
            'user_id' => $owner->id,
            'title' => 'SECRET_PRIVATE_SCHEDULE_OWNER',
        ]);
        Event::factory()->private()->create([
            'user_id' => $owner->id,
            'title' => 'SECRET_PRIVATE_EVENT_OWNER',
            'date' => jkt_today()->toDateString(),
        ]);
        StudyNote::factory()->private()->create([
            'user_id' => $owner->id,
            'subject' => 'SECRET_PRIVATE_NOTE_SUBJECT',
            'material' => 'SECRET_PRIVATE_NOTE_MATERIAL',
            'content' => 'SECRET_PRIVATE_NOTE_BODY',
        ]);
        FocusSession::factory()->create([
            'user_id' => $owner->id,
            'task_id' => $privateTask->id,
            'subject' => 'Jaringan Komputer',
            'status' => FocusSession::STATUS_COMPLETED,
            'actual_focus_sec' => 1500,
            'started_at' => now()->subHour(),
            'ended_at' => now()->subMinutes(35),
        ]);

        // Partner items & aggregate stats (individual items MUST NOT appear; aggregate minutes MUST)
        Task::factory()->create([
            'user_id' => $partner->id,
            'title' => 'SECRET_PARTNER_PUBLIC_TASK',
            'is_private' => false,
        ]);
        StudyNote::factory()->create([
            'user_id' => $partner->id,
            'subject' => 'SECRET_PARTNER_NOTE',
            'content' => 'Isi catatan pasangan',
            'is_private' => false,
        ]);
        DailyStat::create([
            'user_id' => $partner->id,
            'date' => jkt_today()->toDateString(),
            'focus_minutes' => 95,
            'sessions_completed' => 2,
            'tasks_completed' => 1,
            'xp' => 105,
            'bonus_xp_awarded' => false,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'Kerjakan Laporan Basis Data Publik dulu ya!']],
                    ],
                ]],
            ], 200),
        ]);

        $this->actingAs($owner)
            ->post(route('ai.ask'), ['message' => 'Tugas apa yang harus didahulukan?'])
            ->assertRedirect(route('ai.index'));

        $this->actingAs($owner)
            ->post(route('ai.weekly-analysis'))
            ->assertRedirect(route('ai.index'));

        Http::assertSentCount(2);
        Http::assertSent(function (Request $request): bool {
            $body = json_encode($request->data());

            $this->assertNotFalse($body);
            $this->assertStringContainsString('/models/gemini-test-model:generateContent', $request->url());
            $this->assertSame('test-secret-gemini-key', $request->header('x-goog-api-key')[0] ?? null);
            $this->assertStringNotContainsString('test-secret-gemini-key', $request->url());

            // Public items & partner aggregate included
            $this->assertStringContainsString('Laporan Basis Data Publik', $body);
            $this->assertStringContainsString('Kuliah Jaringan Publik', $body);
            $this->assertStringContainsString('Asistensi Kampus Publik', $body);
            $this->assertStringContainsString('OSI Layer Publik', $body);
            $this->assertStringContainsString('95 menit', $body);

            // Private items & partner individual items NEVER included
            $this->assertStringNotContainsString('SECRET_PRIVATE_TASK_OWNER', $body);
            $this->assertStringNotContainsString('SECRET_PRIVATE_SCHEDULE_OWNER', $body);
            $this->assertStringNotContainsString('SECRET_PRIVATE_EVENT_OWNER', $body);
            $this->assertStringNotContainsString('SECRET_PRIVATE_NOTE_SUBJECT', $body);
            $this->assertStringNotContainsString('SECRET_PRIVATE_NOTE_MATERIAL', $body);
            $this->assertStringNotContainsString('SECRET_PRIVATE_NOTE_BODY', $body);
            $this->assertStringNotContainsString('SECRET_PARTNER_PUBLIC_TASK', $body);
            $this->assertStringNotContainsString('SECRET_PARTNER_NOTE', $body);

            return true;
        });

        // Page HTML must NEVER expose API key and escapes output cleanly
        $this->actingAs($owner)
            ->get(route('ai.index'))
            ->assertOk()
            ->assertSee('Kerjakan Laporan Basis Data Publik dulu ya!')
            ->assertSee('Analisis mingguan')
            ->assertSee('bisa keliru')
            ->assertDontSee('test-secret-gemini-key', false);
    }

    public function test_context_builder_limits_size_and_exposes_user_chat_isolation(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        for ($i = 1; $i <= 6; $i++) {
            StudyNote::factory()->create([
                'user_id' => $owner->id,
                'subject' => "Topik {$i}",
                'material' => "Materi {$i}",
                'content' => str_repeat('Ringkasan materi belajar panjang ', 12),
                'is_private' => false,
            ]);
        }

        config(['pawgress.gemini.context_max_chars' => 600]);
        $context = app(ContextBuilder::class)->build($owner);
        $this->assertLessThanOrEqual(600, mb_strlen($context, 'UTF-8'));

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'Halo! <script>alert("xss")</script> Semangat belajar.']],
                    ],
                ]],
            ], 200),
        ]);

        $this->actingAs($owner)
            ->post(route('ai.ask'), ['message' => 'Halo Wabul!'])
            ->assertRedirect(route('ai.index'));

        $this->actingAs($owner)
            ->get(route('ai.index'))
            ->assertOk()
            ->assertSee('Halo Wabul!')
            ->assertDontSee('<script>alert', false)
            ->assertSee('&lt;script&gt;alert', false);

        // Partner sees an isolated conversation history
        $this->actingAs($partner)
            ->get(route('ai.index'))
            ->assertOk()
            ->assertDontSee('Halo Wabul!');
    }

    public function test_daily_usage_limit_is_enforced_per_user(): void
    {
        config(['pawgress.gemini.daily_limit' => 2]);

        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'Siap, lanjut fokus ya!']],
                    ],
                ]],
            ], 200),
        ]);

        $this->actingAs($owner)->post(route('ai.ask'), ['message' => 'Pesan 1'])->assertRedirect(route('ai.index'));
        $this->actingAs($owner)->post(route('ai.ask'), ['message' => 'Pesan 2'])->assertRedirect(route('ai.index'));

        // 3rd request for owner must fail locally without hitting Gemini API
        $this->actingAs($owner)
            ->post(route('ai.ask'), ['message' => 'Pesan 3'])
            ->assertRedirect(route('ai.index'))
            ->assertSessionHas('ai_error');

        Http::assertSentCount(2);

        $this->actingAs($owner)
            ->get(route('ai.index'))
            ->assertOk()
            ->assertSee('Batas pemakaian Wabul AI hari ini (2 permintaan) sudah tercapai.')
            ->assertSee('Sisa kuota hari ini: 0 / 2');

        // Partner has their own independent quota
        $this->actingAs($partner)->post(route('ai.ask'), ['message' => 'Halo dari pasangan'])->assertRedirect(route('ai.index'));
        Http::assertSentCount(3);
    }

    public function test_api_error_or_missing_config_shows_friendly_message_without_breaking_page(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => 'upstream down'], 500),
        ]);

        $this->actingAs($user)
            ->post(route('ai.ask'), ['message' => 'Bagaimana progresku?'])
            ->assertRedirect(route('ai.index'))
            ->assertSessionHas('ai_error');

        $this->actingAs($user)
            ->get(route('ai.index'))
            ->assertOk()
            ->assertSee('Wabul belum bisa terhubung ke layanan AI saat ini.');

        $this->assertSame(0, GeminiMessage::query()->count());

        // Missing API key handled gracefully
        config(['pawgress.gemini.api_key' => '']);

        $this->actingAs($user)
            ->post(route('ai.weekly-analysis'))
            ->assertRedirect(route('ai.index'))
            ->assertSessionHas('ai_error');

        $this->actingAs($user)
            ->get(route('ai.index'))
            ->assertOk()
            ->assertSee('GEMINI_API_KEY atau GEMINI_MODEL belum diatur');
    }

    public function test_factory_reset_clears_gemini_messages_table(): void
    {
        $owner = User::factory()->owner()->create([
            'password' => Hash::make('ownerpass99'),
        ]);
        GeminiMessage::query()->create([
            'user_id' => $owner->id,
            'role' => GeminiMessage::ROLE_USER,
            'content' => 'Halo Wabul',
        ]);

        $this->assertContains('gemini_messages', FactoryResetService::ACTIVITY_TABLES);

        config(['pawgress.factory_reset_pin_hash' => Hash::make('776655')]);
        RateLimiter::clear(app(FactoryResetService::class)->rateLimitKey($owner));

        $this->actingAs($owner)
            ->post(route('factory-reset.destroy'), [
                'pin' => '776655',
                'password' => 'ownerpass99',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('home'));

        $this->assertSame(0, GeminiMessage::query()->count());

        foreach (glob(storage_path('backups/pawgress-*.sqlite')) ?: [] as $file) {
            @unlink($file);
        }
    }

    public function test_vertex_express_aq_key_routes_to_aiplatform_endpoint_with_system_instruction(): void
    {
        config([
            'pawgress.gemini.api_key' => 'AQ.test-express-key',
            'pawgress.gemini.model' => 'gemini-test-model',
            'pawgress.gemini.endpoint' => 'https://aiplatform.googleapis.com/v1/publishers/google',
        ]);

        $user = User::factory()->create();

        Http::fake([
            'https://aiplatform.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'Respon dari Vertex Express!']],
                    ],
                ]],
            ], 200),
        ]);

        $this->actingAs($user)
            ->post(route('ai.ask'), ['message' => 'Cek endpoint express'])
            ->assertRedirect(route('ai.index'));

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $request->url() === 'https://aiplatform.googleapis.com/v1/publishers/google/models/gemini-test-model:generateContent'
                && ($request->header('x-goog-api-key')[0] ?? null) === 'AQ.test-express-key'
                && isset($data['systemInstruction']['parts'][0]['text']);
        });

        $this->actingAs($user)
            ->get(route('ai.index'))
            ->assertOk()
            ->assertSee('Respon dari Vertex Express!');
    }

    public function test_guzzle_curl_factory_accepts_force_ip_resolve_v4_option(): void
    {
        $factory = new \GuzzleHttp\Handler\CurlFactory(3);
        $request = new \GuzzleHttp\Psr7\Request('POST', 'https://aiplatform.googleapis.com/v1/publishers/google/models/gemini-test:generateContent');
        $easy = $factory->create($request, ['force_ip_resolve' => 'v4']);

        $this->assertInstanceOf(\GuzzleHttp\Handler\EasyHandle::class, $easy);
        $factory->release($easy);
    }
}
