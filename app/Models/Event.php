<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'title',
    'date',
    'start_time',
    'end_time',
    'notes',
    'is_private',
    'is_shared',
    'updated_by',
    'lock_version',
    'savings_goal_id',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'is_private' => 'boolean',
            'is_shared' => 'boolean',
            'lock_version' => 'integer',
            'savings_goal_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function savingsGoal(): BelongsTo
    {
        return $this->belongsTo(SavingsGoal::class, 'savings_goal_id');
    }

    public function isLinkedToSavings(): bool
    {
        return $this->savings_goal_id !== null;
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $workspaceIds = User::query()
            ->orderBy('id')
            ->limit(2)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $userId = (int) $user->getKey();
        $partnerId = in_array($userId, $workspaceIds, true)
            ? collect($workspaceIds)->first(fn (int $id) => $id !== $userId)
            : null;

        return $query->where(function (Builder $q) use ($userId, $partnerId) {
            $q->where('user_id', $userId);

            if ($partnerId !== null) {
                $q->orWhere(function (Builder $partnerQuery) use ($partnerId) {
                    $partnerQuery->where('user_id', $partnerId)
                        ->where(function (Builder $visibility) {
                            $visibility->where('is_shared', true)
                                ->orWhere('is_private', false);
                        });
                });
            }
        });
    }
}
