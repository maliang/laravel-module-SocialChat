<?php

namespace Modules\SocialChat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FriendRequest extends Model
{
    protected $table = 'sc_friend_requests';

    const STATUS_PENDING = 'pending';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_REJECTED = 'rejected';
    const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'from_user_id',
        'to_user_id',
        'message',
        'status',
        'handled_at',
    ];

    protected $casts = [
        'handled_at' => 'datetime',
    ];

    /**
     * Get the user who sent the request.
     */
    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'from_user_id');
    }

    /**
     * Get the user who received the request.
     */
    public function toUser(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'to_user_id');
    }

    /**
     * Scope: Get pending requests.
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope: Get requests for a specific user.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('to_user_id', $userId);
    }

    /**
     * Accept the friend request.
     */
    public function accept(): bool
    {
        return $this->update([
            'status' => self::STATUS_ACCEPTED,
            'handled_at' => now(),
        ]);
    }

    /**
     * Reject the friend request.
     */
    public function reject(): bool
    {
        return $this->update([
            'status' => self::STATUS_REJECTED,
            'handled_at' => now(),
        ]);
    }

    /**
     * Expire the friend request.
     */
    public function expire(): bool
    {
        return $this->update([
            'status' => self::STATUS_EXPIRED,
        ]);
    }

    /**
     * Check if the request is pending.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
