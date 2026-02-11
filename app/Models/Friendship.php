<?php

namespace Modules\SocialChat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\RealtimeMsg\Models\Conversation;

class Friendship extends Model
{
    protected $table = 'sc_friendships';

    protected $fillable = [
        'user_id',
        'friend_id',
        'remark',
        'group_name',
        'conversation_id',
        'is_blocked',
        'is_muted',
        'is_pinned',
    ];

    protected $casts = [
        'is_blocked' => 'boolean',
        'is_muted' => 'boolean',
        'is_pinned' => 'boolean',
    ];

    /**
     * Get the user who owns this friendship.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    /**
     * Get the friend user.
     */
    public function friend(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'friend_id');
    }

    /**
     * Get the conversation for this friendship.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Scope: Get friendships for a specific user.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope: Get non-blocked friendships.
     */
    public function scopeNotBlocked($query)
    {
        return $query->where('is_blocked', false);
    }

    /**
     * Scope: Get pinned friendships.
     */
    public function scopePinned($query)
    {
        return $query->where('is_pinned', true);
    }

    /**
     * Block this friend.
     */
    public function block(): bool
    {
        return $this->update(['is_blocked' => true]);
    }

    /**
     * Unblock this friend.
     */
    public function unblock(): bool
    {
        return $this->update(['is_blocked' => false]);
    }

    /**
     * Mute this friend.
     */
    public function mute(): bool
    {
        return $this->update(['is_muted' => true]);
    }

    /**
     * Unmute this friend.
     */
    public function unmute(): bool
    {
        return $this->update(['is_muted' => false]);
    }

    /**
     * Pin this friend.
     */
    public function pin(): bool
    {
        return $this->update(['is_pinned' => true]);
    }

    /**
     * Unpin this friend.
     */
    public function unpin(): bool
    {
        return $this->update(['is_pinned' => false]);
    }

    /**
     * Set remark for this friend.
     */
    public function setRemark(?string $remark): bool
    {
        return $this->update(['remark' => $remark]);
    }
}
