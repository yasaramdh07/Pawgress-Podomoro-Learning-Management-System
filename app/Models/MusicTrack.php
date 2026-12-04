<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'title',
    'youtube_url',
    'youtube_id',
    'kind',
    'position',
])]
class MusicTrack extends Model
{
    public const KIND_VIDEO = 'video';
    public const KIND_PLAYLIST = 'playlist';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kindLabel(): string
    {
        return $this->kind === self::KIND_PLAYLIST ? 'Playlist' : 'Video';
    }
}
