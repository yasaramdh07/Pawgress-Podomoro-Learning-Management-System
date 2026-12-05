<?php

namespace Tests\Feature;

use App\Models\MusicTrack;
use App\Models\User;
use App\Services\FactoryResetService;
use App\Services\YouTubeUrlParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class MusicTrackTest extends TestCase
{
    use RefreshDatabase;

    public function test_youtube_url_parser_accepts_valid_formats_and_rejects_invalid_or_non_youtube_urls(): void
    {
        $parser = app(YouTubeUrlParser::class);

        $validCases = [
            'https://www.youtube.com/watch?v=jfKfPfyJRdk' => [
                'kind' => MusicTrack::KIND_VIDEO,
                'youtube_id' => 'jfKfPfyJRdk',
            ],
            'https://youtu.be/jfKfPfyJRdk?t=30' => [
                'kind' => MusicTrack::KIND_VIDEO,
                'youtube_id' => 'jfKfPfyJRdk',
            ],
            'https://m.youtube.com/watch?v=5qap5aO4i9A' => [
                'kind' => MusicTrack::KIND_VIDEO,
                'youtube_id' => '5qap5aO4i9A',
            ],
            'https://music.youtube.com/watch?v=jfKfPfyJRdk' => [
                'kind' => MusicTrack::KIND_VIDEO,
                'youtube_id' => 'jfKfPfyJRdk',
            ],
            'https://www.youtube.com/playlist?list=PLFgquLnL59alCl_2TQvOiD5Vgm1hCaGSI' => [
                'kind' => MusicTrack::KIND_PLAYLIST,
                'youtube_id' => 'PLFgquLnL59alCl_2TQvOiD5Vgm1hCaGSI',
            ],
            'https://www.youtube.com/watch?v=jfKfPfyJRdk&list=PLFgquLnL59alCl_2TQvOiD5Vgm1hCaGSI' => [
                'kind' => MusicTrack::KIND_PLAYLIST,
                'youtube_id' => 'PLFgquLnL59alCl_2TQvOiD5Vgm1hCaGSI',
            ],
            'https://youtu.be/jfKfPfyJRdk?list=PLFgquLnL59alCl_2TQvOiD5Vgm1hCaGSI' => [
                'kind' => MusicTrack::KIND_PLAYLIST,
                'youtube_id' => 'PLFgquLnL59alCl_2TQvOiD5Vgm1hCaGSI',
            ],
            // Mix/Radio/WatchLater auto-lists paired with a video ID play as single video (embeddable)
            'https://www.youtube.com/watch?v=jfKfPfyJRdk&list=RDjfKfPfyJRdk&start_radio=1' => [
                'kind' => MusicTrack::KIND_VIDEO,
                'youtube_id' => 'jfKfPfyJRdk',
            ],
            'https://www.youtube.com/watch?v=jfKfPfyJRdk&list=WL' => [
                'kind' => MusicTrack::KIND_VIDEO,
                'youtube_id' => 'jfKfPfyJRdk',
            ],
        ];

        foreach ($validCases as $url => $expected) {
            $parsed = $parser->parse($url);
            $this->assertNotNull($parsed, "URL seharusnya valid: {$url}");
            $this->assertSame($expected['kind'], $parsed['kind']);
            $this->assertSame($expected['youtube_id'], $parsed['youtube_id']);
        }

        $invalidCases = [
            'https://vimeo.com/123456789',
            'https://open.spotify.com/track/4uLU6hMCjMI75M1A2tKUQC',
            'https://evil-youtube.com/watch?v=jfKfPfyJRdk',
            'https://youtube.com.evil.com/watch?v=jfKfPfyJRdk',
            'https://user@youtube.com/watch?v=jfKfPfyJRdk',
            'javascript:alert(1)',
            'https://www.youtube.com/watch?v=pendek',
            'https://www.youtube.com/playlist?list=short',
            'https://www.youtube.com/@lofi',
            'bukan url sama sekali',
        ];

        foreach ($invalidCases as $url) {
            $this->assertNull($parser->parse($url), "URL seharusnya ditolak: {$url}");
        }
    }

    public function test_music_tracks_are_strictly_scoped_per_owner_and_support_crud_and_reorder(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        // Reject invalid non-YouTube URL on server
        $this->actingAs($owner)
            ->from(route('music.index'))
            ->post(route('music.store'), [
                'title' => 'Lagu Palsu',
                'youtube_url' => 'https://youtube.com.evil.com/watch?v=jfKfPfyJRdk',
            ])
            ->assertRedirect(route('music.index'))
            ->assertSessionHasErrors('youtube_url');

        // Add two valid tracks for owner
        $this->actingAs($owner)
            ->post(route('music.store'), [
                'title' => 'Lofi Study Beats',
                'youtube_url' => 'https://youtu.be/jfKfPfyJRdk?t=12',
            ])
            ->assertRedirect(route('music.index'));

        $this->actingAs($owner)
            ->post(route('music.store'), [
                'title' => 'Synthwave Coding',
                'youtube_url' => 'https://www.youtube.com/watch?v=4xDzrJKXOOY&list=PLFgquLnL59alCl_2TQvOiD5Vgm1hCaGSI',
            ])
            ->assertRedirect(route('music.index'));

        $first = MusicTrack::query()->where('title', 'Lofi Study Beats')->firstOrFail();
        $second = MusicTrack::query()->where('title', 'Synthwave Coding')->firstOrFail();

        $this->assertSame(MusicTrack::KIND_VIDEO, $first->kind);
        $this->assertSame(1, $first->position);
        $this->assertSame(MusicTrack::KIND_PLAYLIST, $second->kind);
        $this->assertSame(2, $second->position);

        // Partner cannot see owner's tracks and cannot modify/move/delete them
        $this->actingAs($partner)
            ->get(route('music.index'))
            ->assertOk()
            ->assertDontSee('Lofi Study Beats')
            ->assertDontSee('Synthwave Coding');

        $this->actingAs($partner)
            ->getJson(route('music.tracks'))
            ->assertOk()
            ->assertJson(['tracks' => []]);

        $this->actingAs($partner)
            ->patch(route('music.update', $first), ['title' => 'Dibajak'])
            ->assertForbidden();
        $this->actingAs($partner)
            ->post(route('music.move', $first), ['direction' => 'down'])
            ->assertForbidden();
        $this->actingAs($partner)
            ->delete(route('music.destroy', $first))
            ->assertForbidden();

        // Owner reorders second track up, renames first track, and deletes second track
        $this->actingAs($owner)
            ->post(route('music.move', $second), ['direction' => 'up'])
            ->assertRedirect(route('music.index'));

        $this->assertSame(1, $second->fresh()->position);
        $this->assertSame(2, $first->fresh()->position);

        $this->actingAs($owner)
            ->patch(route('music.update', $first), ['title' => 'Lofi Study Renamed'])
            ->assertRedirect(route('music.index'));

        $this->assertSame('Lofi Study Renamed', $first->fresh()->title);

        $this->actingAs($owner)
            ->delete(route('music.destroy', $second))
            ->assertRedirect(route('music.index'));

        $this->assertDatabaseMissing('music_tracks', ['id' => $second->id]);
        $this->assertSame(1, $first->fresh()->position);
    }

    public function test_persistent_turbo_player_renders_hidden_without_autoplay_until_clicked(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="px-music-player"', false)
            ->assertSee('data-turbo-permanent', false)
            ->assertSee('id="px-music-yt-frame"', false)
            ->assertSee('data-px-draggable="music-player"', false)
            ->assertSee('data-px-draggable="mini-timer"', false)
            ->assertSee('data-px-music-status', false);
    }

    public function test_turbo_in_place_render_preserves_music_iframe_without_reparenting(): void
    {
        $pawgressJs = file_get_contents(public_path('assets/js/pawgress.js'));
        $musicJs = file_get_contents(public_path('assets/js/music.js'));

        $this->assertNotFalse($pawgressJs);
        $this->assertNotFalse($musicJs);

        $this->assertStringContainsString('turbo:before-render', $pawgressJs);
        $this->assertStringContainsString('event.detail.render', $pawgressJs);
        $this->assertStringContainsString("removeAttribute('data-turbo-permanent')", $pawgressJs);
        $this->assertStringContainsString('document.body.contains', $musicJs);
    }

    public function test_factory_reset_clears_music_tracks_and_readme_documents_mobile_limitation(): void
    {
        $owner = User::factory()->owner()->create([
            'password' => Hash::make('ownerpass99'),
        ]);
        MusicTrack::query()->create([
            'user_id' => $owner->id,
            'title' => 'Track 1',
            'youtube_url' => 'https://www.youtube.com/watch?v=jfKfPfyJRdk',
            'youtube_id' => 'jfKfPfyJRdk',
            'kind' => MusicTrack::KIND_VIDEO,
            'position' => 1,
        ]);

        $this->assertContains('music_tracks', FactoryResetService::ACTIVITY_TABLES);

        config(['pawgress.factory_reset_pin_hash' => Hash::make('776655')]);
        RateLimiter::clear(app(FactoryResetService::class)->rateLimitKey($owner));

        $this->actingAs($owner)
            ->post(route('factory-reset.destroy'), [
                'pin' => '776655',
                'password' => 'ownerpass99',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('home'));

        $this->assertSame(0, MusicTrack::query()->count());

        $readme = file_get_contents(base_path('README.md'));
        $this->assertNotFalse($readme);
        $this->assertStringContainsString('sering berhenti saat layar mati', $readme);

        foreach (glob(storage_path('backups/pawgress-*.sqlite')) ?: [] as $file) {
            @unlink($file);
        }
    }
}
