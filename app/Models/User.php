<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'password', 'avatar_path', 'is_owner', 'must_change_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_owner' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * Get tasks belonging to this user.
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Get weekly routines belonging to this user.
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * Get one-off agenda events belonging to this user.
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Get focus timer sessions belonging to this user.
     */
    public function focusSessions(): HasMany
    {
        return $this->hasMany(FocusSession::class);
    }

    /**
     * Get study notes belonging to this user.
     */
    public function studyNotes(): HasMany
    {
        return $this->hasMany(StudyNote::class);
    }

    /**
     * Get daily stats belonging to this user.
     */
    public function dailyStats(): HasMany
    {
        return $this->hasMany(DailyStat::class);
    }

    /**
     * Get streak summary belonging to this user.
     */
    public function streak(): HasOne
    {
        return $this->hasOne(Streak::class);
    }

    /**
     * Get messages sent by this user.
     */
    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    /**
     * Get messages received by this user.
     */
    public function receivedMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    /**
     * Get Gemini AI chat messages belonging to this user.
     */
    public function geminiMessages(): HasMany
    {
        return $this->hasMany(GeminiMessage::class);
    }

    /**
     * Get saved YouTube music tracks belonging to this user.
     */
    public function musicTracks(): HasMany
    {
        return $this->hasMany(MusicTrack::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Get Web Push device subscriptions belonging to this user.
     */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class)->orderByDesc('last_used_at')->orderByDesc('id');
    }

    /**
     * Get notification preferences belonging to this user.
     */
    public function notificationSetting(): HasOne
    {
        return $this->hasOne(NotificationSetting::class);
    }

    /**
     * Get notification delivery logs belonging to this user.
     */
    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    /**
     * Get the other user (partner) in this two-person workspace.
     */
    public function partner(): ?self
    {
        return static::query()
            ->whereKeyNot($this->getKey())
            ->orderBy('id')
            ->first();
    }

    /**
     * Public URL for the user's avatar, falling back to default Wabul icon.
     */
    public function avatarUrl(): string
    {
        if ($this->avatar_path && is_file(public_path($this->avatar_path))) {
            return '/' . ltrim($this->avatar_path, '/');
        }

        return '/assets/brand/logo-icon.svg';
    }
}
