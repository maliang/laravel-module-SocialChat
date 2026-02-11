<?php

namespace Modules\SocialChat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupRequest extends Model
{
    protected $table = 'sc_group_requests';

    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'group_id',
        'user_id',
        'message',
        'status',
        'handled_by',
        'handled_at',
    ];

    protected $casts = [
        'handled_at' => 'datetime',
    ];

    /**
     * Get the group.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * Get the user who requested to join.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    /**
     * Get the user who handled the request.
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'handled_by');
    }

    /**
     * Scope: Get pending requests.
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope: Get requests for a specific group.
     */
    public function scopeForGroup($query, int $groupId)
    {
        return $query->where('group_id', $groupId);
    }

    /**
     * Approve the request.
     */
    public function approve(int $handlerId): bool
    {
        return $this->update([
            'status' => self::STATUS_APPROVED,
            'handled_by' => $handlerId,
            'handled_at' => now(),
        ]);
    }

    /**
     * Reject the request.
     */
    public function reject(int $handlerId): bool
    {
        return $this->update([
            'status' => self::STATUS_REJECTED,
            'handled_by' => $handlerId,
            'handled_at' => now(),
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
