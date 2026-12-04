<?php

namespace App\Models;

use Database\Factories\StudyNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'session_id',
    'subject',
    'material',
    'progress_percent',
    'content',
    'is_private',
])]
class StudyNote extends Model
{
    /** @use HasFactory<StudyNoteFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'progress_percent' => 'integer',
            'is_private' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(FocusSession::class, 'session_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(StudyNoteVersion::class, 'study_note_id')->latest('id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('user_id', $user->getKey())
                ->orWhere('is_private', false);
        });
    }
}
