<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\SavingsActivityLog;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Models\SavingsItem;
use App\Models\SavingsItemShare;
use App\Models\User;
use App\Services\Ai\ContextBuilder;
use App\Services\FactoryResetService;
use App\Services\Savings\SavingsPdfExporter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Tests\TestCase;

class SavingsTask22Test extends TestCase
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

    /**
     * @return array{0: User, 1: User}
     */
    private function makeCouple(): array
    {
        $owner = User::factory()->owner()->create([
            'name' => 'Ilyasa',
            'username' => 'yasaramdh',
            'password' => Hash::make('ownerpass99'),
        ]);

        $partner = User::factory()->create([
            'name' => 'Wangi',
            'username' => 'wangiputri',
            'password' => Hash::make('partnerpass99'),
        ]);

        return [$owner, $partner];
    }

    /**
     * @return array<int, string>
     */
    private function findPdfFiles(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $found = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isFile() && strtolower($fileInfo->getExtension()) === 'pdf') {
                $found[] = $fileInfo->getPathname();
            }
        }

        return $found;
    }

    public function test_pdf_export_returns_valid_pdf_with_clean_filename_and_stores_no_pdf_file_on_disk(): void
    {
        Carbon::setTestNow('2026-12-26 10:00:00');
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Ke Perpusnas & Kota Tua!',
            'category' => 'trip',
            'note' => 'Berangkat pagi naik KRL',
            'activity_date' => '2027-02-14',
            'deadline' => '2027-02-07',
            'items' => [
                [
                    'name' => 'Ongkos KRL & MRT',
                    'estimated_amount' => '150.000',
                    'actual_amount' => '140.000',
                    'bearer_mode' => 'even',
                ],
                [
                    'name' => 'Makan siang kafe',
                    'estimated_amount' => '350.000',
                    'bearer_mode' => 'me',
                ],
            ],
        ])->assertRedirect();

        $goal = SavingsGoal::query()->firstOrFail();

        $this->actingAs($owner)->post(route('savings.contributions.store', $goal), [
            'user_id' => $owner->id,
            'amount' => '200.000',
            'contributed_on' => '2026-12-26',
            'note' => 'Setoran pertama',
        ])->assertRedirect();

        $this->actingAs($partner)->post(route('savings.contributions.store', $goal), [
            'user_id' => $partner->id,
            'amount' => '75.000',
            'contributed_on' => '2026-12-26',
            'note' => 'Setoran Wangi',
        ])->assertRedirect();

        $pdfsBefore = $this->findPdfFiles(storage_path());

        // Halaman detail menampilkan tombol Ekspor PDF menuju /celengan/{goal}/export.pdf
        $this->actingAs($owner)
            ->get(route('savings.show', $goal))
            ->assertOk()
            ->assertSee('Ekspor PDF')
            ->assertSee('/celengan/' . $goal->id . '/export.pdf', false);

        // Kedua akun dapat mengunduh PDF langsung dari memori
        $response = $this->actingAs($partner)->get('/celengan/' . $goal->id . '/export.pdf');

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));

        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment;', $disposition);
        $this->assertStringContainsString('celengan-ke-perpusnas-kota-tua-20261226.pdf', $disposition);

        $pdfBytes = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertStringContainsString('%%EOF', $pdfBytes);
        $this->assertGreaterThan(1000, strlen($pdfBytes));

        // Pastikan tidak ada berkas PDF yang disimpan di storage/ setelah ekspor
        $pdfsAfter = $this->findPdfFiles(storage_path());
        $this->assertSame($pdfsBefore, $pdfsAfter);
    }

    public function test_pdf_export_handles_empty_goal_and_escapes_html_or_script_characters(): void
    {
        Carbon::setTestNow('2026-12-26 11:00:00');
        [$owner] = $this->makeCouple();

        // 1. Target kosong (tanpa keperluan, tanpa nominal manual, tanpa setoran, tanpa deadline)
        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Target Kosong Tanpa Isi',
            'category' => 'other',
        ])->assertRedirect();

        $emptyGoal = SavingsGoal::query()->latest('id')->firstOrFail();

        $emptyRes = $this->actingAs($owner)->get(route('savings.export-pdf', $emptyGoal));
        $emptyRes->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $emptyRes->getContent());

        // 2. Judul, catatan, keperluan, dan setoran berisi karakter HTML/script/traversal
        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => '../../<script>alert("xss")</script> & <b>Liburan</b>',
            'category' => 'study',
            'note' => '<img src="https://evil.example/track.png" onerror="alert(1)">',
            'items' => [
                [
                    'name' => '<svg onload=alert(2)>Buku</svg>',
                    'estimated_amount' => '120.000',
                    'bearer_mode' => 'me',
                ],
            ],
        ])->assertRedirect();

        $xssGoal = SavingsGoal::query()->latest('id')->firstOrFail();

        $this->actingAs($owner)->post(route('savings.contributions.store', $xssGoal), [
            'user_id' => $owner->id,
            'amount' => '50.000',
            'note' => '<script>steal()</script>',
        ])->assertRedirect();

        $exporter = app(SavingsPdfExporter::class);

        // Nama berkas bersih dari slash, titik-titik, kurung sudut, dan tanda kutip
        $filename = $exporter->filenameFor($xssGoal);
        $this->assertMatchesRegularExpression('/^celengan-[a-z0-9\-]+-20261226\.pdf$/', $filename);
        $this->assertStringNotContainsString('..', $filename);
        $this->assertStringNotContainsString('<', $filename);
        $this->assertStringNotContainsString('/', $filename);

        // HTML template PDF meng-escape semua karakter berbahaya & memuat logo sebagai data URI
        $reportData = $exporter->buildReportData($xssGoal);
        $renderedHtml = view('pdf.savings-goal', $reportData)->render();

        $this->assertStringNotContainsString('<script>alert("xss")</script>', $renderedHtml);
        $this->assertStringNotContainsString('<img src="https://evil.example', $renderedHtml);
        $this->assertStringNotContainsString('<svg onload=alert(2)>', $renderedHtml);
        $this->assertStringNotContainsString('<script>steal()</script>', $renderedHtml);
        $this->assertStringContainsString('&lt;b&gt;Liburan&lt;/b&gt;', $renderedHtml);
        $this->assertStringContainsString('data:image/png;base64,', $renderedHtml);
        $this->assertStringContainsString('Dibuat dengan Pawgress', $renderedHtml);
        $this->assertFalse((bool) config('dompdf.options.enable_remote'));

        // Render PDF penuh tetap berhasil tanpa galat
        $xssPdfRes = $this->actingAs($owner)->get(route('savings.export-pdf', $xssGoal));
        $xssPdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $xssPdfRes->getContent());
    }

    public function test_pdf_export_enforces_two_account_policy_rate_limit_and_safe_failure_handling(): void
    {
        [$owner, $partner] = $this->makeCouple();
        $outsider = User::factory()->create([
            'name' => 'Orang Luar',
            'username' => 'outsider_pdf',
        ]);

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'JudulRahasiaJanganBocorKeLog',
            'category' => 'date',
            'manual_target_amount' => '777.888',
        ])->assertRedirect();

        $goal = SavingsGoal::query()->firstOrFail();

        // Akses ditolak untuk tamu dan akun ketiga
        $this->post(route('logout'));
        $this->get(route('savings.export-pdf', $goal))->assertRedirect(route('login'));
        $this->actingAs($outsider)->get(route('savings.export-pdf', $goal))->assertForbidden();

        // Rate limit 10 per menit per pengguna
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($owner)->get(route('savings.export-pdf', $goal))->assertOk();
        }
        $this->actingAs($owner)->get(route('savings.export-pdf', $goal))->assertStatus(429);

        // Pasangan memiliki kuota terpisah sehingga tetap bisa mengunduh
        $this->actingAs($partner)->get(route('savings.export-pdf', $goal))->assertOk();
    }

    public function test_pdf_export_failure_redirects_cleanly_and_logs_without_leaking_sensitive_data(): void
    {
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'JudulRahasiaJanganBocorKeLog',
            'category' => 'date',
            'manual_target_amount' => '777.888',
        ])->assertRedirect();

        $goal = SavingsGoal::query()->firstOrFail();

        Log::spy();

        $mock = $this->mock(SavingsPdfExporter::class);
        $mock->shouldReceive('filenameFor')->andReturn('celengan-gagal.pdf');
        $mock->shouldReceive('render')->andThrow(new RuntimeException('Dompdf kehabisan memori'));

        $this->actingAs($partner)
            ->get(route('savings.export-pdf', $goal))
            ->assertRedirect(route('savings.show', $goal))
            ->assertSessionHas('status', 'PDF gagal dibuat. Coba lagi sebentar lagi.');

        $this->actingAs($partner)
            ->withHeader('X-Px-Pdf-Fetch', '1')
            ->get(route('savings.export-pdf', $goal))
            ->assertStatus(500)
            ->assertJson(['message' => 'PDF gagal dibuat. Coba lagi sebentar lagi.']);

        Log::shouldHaveReceived('error')
            ->twice()
            ->withArgs(function (string $message, array $context): bool {
                $encoded = (string) json_encode($context);

                return str_contains($message, 'Savings PDF export failed')
                    && ! str_contains($encoded, 'JudulRahasiaJanganBocorKeLog')
                    && ! str_contains($encoded, '777888')
                    && ! str_contains($encoded, '777.888');
            });
    }

    public function test_gemini_context_and_ai_payload_never_leak_savings_data_or_linked_savings_events(): void
    {
        Carbon::setTestNow('2026-12-26 12:00:00');
        [$owner, $partner] = $this->makeCouple();

        // Buat target dengan tanggal kegiatan HARI INI (membuat agenda berdua tertaut di tabel events!)
        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'TargetRahasiaBeliCincin2027',
            'category' => 'date',
            'note' => 'CatatanKeuanganRahasia999',
            'activity_date' => '2026-12-26',
            'deadline' => '2026-12-26',
            'items' => [
                [
                    'name' => 'ItemRahasiaEmasPutih',
                    'estimated_amount' => '8.765.432',
                    'bearer_mode' => 'even',
                ],
            ],
        ])->assertRedirect();

        $goal = SavingsGoal::query()->firstOrFail();

        // Pastikan agenda tertaut benar-benar ada di tabel events hari ini
        $this->assertDatabaseHas('events', [
            'savings_goal_id' => $goal->id,
            'title' => 'TargetRahasiaBeliCincin2027',
        ]);

        $this->actingAs($partner)->post(route('savings.contributions.store', $goal), [
            'user_id' => $partner->id,
            'amount' => '1.234.567',
            'note' => 'SetoranRahasiaGajiDesember',
        ])->assertRedirect();

        $forbiddenTokens = [
            'TargetRahasiaBeliCincin2027',
            'CatatanKeuanganRahasia999',
            'ItemRahasiaEmasPutih',
            'SetoranRahasiaGajiDesember',
            'Dari Celengan',
            '8.765.432',
            '8765432',
            '1.234.567',
            '1234567',
        ];

        $contextBuilder = app(ContextBuilder::class);
        foreach ([$owner, $partner] as $viewer) {
            $contextText = $contextBuilder->build($viewer);
            foreach ($forbiddenTokens as $secret) {
                $this->assertStringNotContainsString(
                    $secret,
                    $contextText,
                    "Kebocoran data Celengan '{$secret}' terdeteksi pada ContextBuilder!"
                );
            }
        }

        // Uji juga payload keluar sesungguhnya saat memanggil Tanya Wabul (Gemini API)
        config([
            'pawgress.gemini.api_key' => 'fake-test-gemini-key',
            'pawgress.gemini.model' => 'gemini-2.5-flash',
        ]);

        $capturedBodies = [];
        Http::fake(function ($request) use (&$capturedBodies) {
            $capturedBodies[] = $request->body();

            return Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [['text' => 'Halo! Semangat belajarnya hari ini.']],
                        ],
                    ],
                ],
            ], 200);
        });

        $this->actingAs($owner)
            ->post(route('ai.ask'), ['message' => 'Apa saja agendaku hari ini?'])
            ->assertRedirect();

        $this->assertNotEmpty($capturedBodies);
        foreach ($capturedBodies as $rawPayload) {
            foreach ($forbiddenTokens as $secret) {
                $this->assertStringNotContainsString(
                    $secret,
                    $rawPayload,
                    "Kebocoran data Celengan '{$secret}' terdeteksi pada payload HTTP Gemini!"
                );
            }
        }
    }

    public function test_factory_reset_deletes_all_savings_tables_and_linked_agendas(): void
    {
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Liburan Semester Depan',
            'category' => 'trip',
            'activity_date' => '2027-03-15',
            'deadline' => '2027-03-01',
            'items' => [
                [
                    'name' => 'Tiket & Hotel',
                    'estimated_amount' => '2.400.000',
                    'bearer_mode' => 'even',
                ],
            ],
        ])->assertRedirect();

        $goal = SavingsGoal::query()->firstOrFail();

        $this->actingAs($partner)->post(route('savings.contributions.store', $goal), [
            'user_id' => $partner->id,
            'amount' => '600.000',
        ])->assertRedirect();

        $this->assertSame(1, Event::query()->whereNotNull('savings_goal_id')->count());
        $this->assertGreaterThan(0, SavingsGoal::withTrashed()->count());
        $this->assertGreaterThan(0, SavingsItem::withTrashed()->count());
        $this->assertGreaterThan(0, SavingsItemShare::query()->count());
        $this->assertGreaterThan(0, SavingsContribution::withTrashed()->count());
        $this->assertGreaterThan(0, SavingsActivityLog::query()->count());

        config(['pawgress.factory_reset_pin_hash' => Hash::make('776655')]);
        RateLimiter::clear(app(FactoryResetService::class)->rateLimitKey($owner));

        $this->actingAs($owner)
            ->post(route('factory-reset.destroy'), [
                'pin' => '776655',
                'password' => 'ownerpass99',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('home'));

        foreach ([
            'savings_goals',
            'savings_items',
            'savings_item_shares',
            'savings_contributions',
            'savings_activity_logs',
            'events',
        ] as $table) {
            $this->assertSame(0, DB::table($table)->count(), "Tabel {$table} harus kosong setelah factory reset.");
        }
    }
}
