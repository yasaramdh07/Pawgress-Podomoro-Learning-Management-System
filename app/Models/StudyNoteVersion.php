<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['study_note_id', 'content', 'source', 'created_at'])]
class StudyNoteVersion extends Model
{
    public const SOURCE_MANUAL = 'manual';
    public const SOURCE_AI_TIDY = 'ai_tidy';
    public const SOURCE_AI_SUMMARY = 'ai_summary';

    public const MAX_VERSIONS_PER_NOTE = 5;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(StudyNote::class, 'study_note_id');
    }
}
