<?php

namespace Tests\Feature;

use App\Models\FocusSession;
use App\Models\StudyNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobilePolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_css_implements_phase3_mobile_tokens_zindex_scale_hover_media_and_dvh(): void
    {
        $css = file_get_contents(public_path('assets/css/pawgress.css'));
        $this->assertNotFalse($css);

        // Variabel tumpukan bawah & safe-area
        $this->assertStringContainsString('--bottom-nav-h:', $css);
        $this->assertStringContainsString('--mini-player-h:', $css);
        $this->assertStringContainsString('--mini-timer-h:', $css);
        $this->assertStringContainsString('--safe-bottom:', $css);

        // Skala z-index tetap (konten 0, nav 20, mini-player 30, mini-timer 40, fab 50, toast 60, modal 70, alert 80)
        $this->assertStringContainsString('--z-content: 0;', $css);
        $this->assertStringContainsString('--z-nav: 20;', $css);
        $this->assertStringContainsString('--z-mini-player: 30;', $css);
        $this->assertStringContainsString('--z-mini-timer: 40;', $css);
        $this->assertStringContainsString('--z-fab: 50;', $css);
        $this->assertStringContainsString('--z-toast: 60;', $css);
        $this->assertStringContainsString('--z-modal: 70;', $css);
        $this->assertStringContainsString('--z-alert: 80;', $css);

        // Aturan sentuh, wrapping, modal scrollable, dan timer landscape
        $this->assertStringContainsString('touch-action: manipulation;', $css);
        $this->assertStringContainsString('@media (hover: hover)', $css);
        $this->assertStringContainsString('overflow-wrap: anywhere;', $css);
        $this->assertStringContainsString('max-height: calc(100dvh - 32px', $css);
        $this->assertStringContainsString('@media (orientation: landscape) and (max-height: 500px)', $css);

        // Tidak ada 100vh dan tidak ada duplikasi .px-skip-link
        $this->assertStringNotContainsString('100vh', $css);
        $this->assertSame(1, substr_count($css, '.px-skip-link {'));
    }

    public function test_js_handles_bottom_stack_visual_viewport_and_single_more_menu_delegation(): void
    {
        $js = file_get_contents(public_path('assets/js/pawgress.js'));
        $this->assertNotFalse($js);

        $this->assertStringContainsString('syncBottomStackHeights', $js);
        $this->assertStringContainsString('window.visualViewport', $js);
        $this->assertStringContainsString('px-kbd-open', $js);
        $this->assertStringContainsString('pxMoreBound', $js);
    }

    public function test_key_mobile_pages_and_modals_render_updated_responsive_markup(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        $note = StudyNote::query()->create([
            'user_id' => $owner->id,
            'subject' => 'Algoritma',
            'material' => 'Graf dan Pohon',
            'progress_percent' => 60,
            'content' => 'Catatan awal untuk uji tampilan mobile.',
            'is_private' => false,
        ]);

        FocusSession::query()->create([
            'user_id' => $owner->id,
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

        // Layout bawah + badge pesan
        $this->actingAs($owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('px-bottom-nav__icon-wrap', false)
            ->assertSee('px-btn-mobile-full', false);

        // Timer punya stage untuk landscape
        $this->actingAs($owner)
            ->get(route('timer.index'))
            ->assertOk()
            ->assertSee('px-timer-console__stage', false)
            ->assertSee('px-action-danger', false);

        // Pesan & Tanya Wabul punya komposer sticky
        $this->actingAs($owner)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('px-composer', false);

        $this->actingAs($owner)
            ->get(route('ai.index'))
            ->assertOk()
            ->assertSee('px-composer', false)
            ->assertSee('Sisa kuota hari ini:', false);

        // Catatan + modal Wabul Rapihin sticky footer
        $this->actingAs($owner)
            ->get(route('notes.show', $note))
            ->assertOk()
            ->assertSee('data-px-tidy-step-foot="result"', false)
            ->assertSee('px-modal__foot', false);

        // Galat 403/404/500 tetap ringkas dengan shortHeading + pesan lengkap
        $view403 = view('errors.403')->render();
        $view404 = view('errors.404')->render();
        $view500 = view('errors.500')->render();

        $this->assertStringContainsString('Akses ditolak.', $view403);
        $this->assertStringContainsString('Kamu tidak punya akses ke halaman ini.', $view403);
        $this->assertStringContainsString('Halaman tidak ada.', $view404);
        $this->assertStringContainsString('Server bermasalah.', $view500);
        $this->assertStringContainsString('Ada yang rusak di sisi server. Coba lagi sebentar lagi.', $view500);
    }
}
