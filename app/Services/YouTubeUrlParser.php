<?php

namespace App\Services;

use App\Models\MusicTrack;

class YouTubeUrlParser
{
    /** @var array<int, string> */
    private const ALLOWED_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'music.youtube.com',
        'youtu.be',
        'www.youtu.be',
    ];

    private const VIDEO_ID_REGEX = '/^[A-Za-z0-9_-]{11}$/';
    private const PLAYLIST_ID_REGEX = '/^[A-Za-z0-9_-]{10,64}$/';

    /**
     * Parse dan validasi URL YouTube (youtube.com/watch, youtu.be, playlist / parameter list).
     *
     * @return array{kind: string, youtube_id: string, canonical_url: string}|null
     */
    public function parse(string $url): ?array
    {
        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/\s/', $trimmed)) {
            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || ! in_array($host, self::ALLOWED_HOSTS, true)) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $path = trim((string) ($parts['path'] ?? ''), '/');
        $params = [];
        if (isset($parts['query'])) {
            parse_str($parts['query'], $params);
        }

        // Prioritaskan parameter list jika berupa playlist YouTube yang valid (kecuali mix/radio otomatis RD/WL/LL)
        if (isset($params['list']) && is_string($params['list']) && preg_match(self::PLAYLIST_ID_REGEX, $params['list'])) {
            $listId = $params['list'];
            $isAutoMix = (bool) preg_match('/^(RD|WL|LL)/i', $listId);

            if (! $isAutoMix || (! isset($params['v']) && ! in_array($host, ['youtu.be', 'www.youtu.be'], true))) {
                return [
                    'kind' => MusicTrack::KIND_PLAYLIST,
                    'youtube_id' => $listId,
                    'canonical_url' => "https://www.youtube.com/playlist?list={$listId}",
                ];
            }
        }

        // Format pendek youtu.be/{id}
        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $segments = $path !== '' ? explode('/', $path) : [];
            $candidate = $segments[0] ?? '';

            if (preg_match(self::VIDEO_ID_REGEX, $candidate)) {
                return [
                    'kind' => MusicTrack::KIND_VIDEO,
                    'youtube_id' => $candidate,
                    'canonical_url' => "https://www.youtube.com/watch?v={$candidate}",
                ];
            }

            return null;
        }

        // Format youtube.com/watch?v={id}
        if ($path === 'watch' && isset($params['v']) && is_string($params['v']) && preg_match(self::VIDEO_ID_REGEX, $params['v'])) {
            $videoId = $params['v'];

            return [
                'kind' => MusicTrack::KIND_VIDEO,
                'youtube_id' => $videoId,
                'canonical_url' => "https://www.youtube.com/watch?v={$videoId}",
            ];
        }

        // Format /embed/{id}, /shorts/{id}, /live/{id}
        if (preg_match('#^(?:embed|shorts|live)/([A-Za-z0-9_-]{11})$#', $path, $matches)) {
            $videoId = $matches[1];

            return [
                'kind' => MusicTrack::KIND_VIDEO,
                'youtube_id' => $videoId,
                'canonical_url' => "https://www.youtube.com/watch?v={$videoId}",
            ];
        }

        return null;
    }
}
