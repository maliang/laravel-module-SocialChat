<?php

namespace Modules\SocialChat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupMember extends Model
{
    protected $table = 'sc_group_members';

    protected $fillable = [
        'group_id',
        'user_id',
        'role',
        'nickname',
        'is_muted',
        'muted_until',
        'is_blocked',
        'invited_by',
        'joined_at',
    ];

    protected $casts = [
        'is_muted' => 'boolean',
        'is_blocked' => 'boolean',
        'muted_until' => 'datetime',
        'joined_at' => 'datetime',
    ];

    /**
     * Get the group this member belongs to.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * Get the user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    /**
     * Get the user who invited this member.
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'invited_by');
    }

    /**
     * Scope: Get active members (not blocked).
     */
    public function scopeActive($query)
    {
        return $query->where('is_blocked', false);
    }

    /**
     * Scope: Get admin members.
     */
    public function scopeAdmins($query)
    {
        return $query->whereIn('role', [Group::ROLE_OWNER, Group::ROLE_ADMIN]);
    }

    /**
     * Check if this member is the owner.
     */
    public function isOwner(): bool
    {
        return $this->role === Group::ROLE_OWNER;
    }

    /**
     * Check if this member is an admin.
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, [Group::ROLE_OWNER, Group::ROLE_ADMIN]);
    }

    /**
     * Mute this member until a specific time.
     */
    public function mute(?\DateTime $until = null): bool
    {
        return $this->update([
            'is_muted' => true,
            'muted_until' => $until,
        ]);
    }

    /**
     * Unmute this member.
     */
    public function unmute(): bool
    {
        return $this->update([
            'is_muted' => false,
            'muted_until' => null,
        ]);
    }

    /**
     * Promote to admin.
     */
    public function promote(): bool
    {
        if ($this->role === Group::ROLE_OWNER) {
            return false;
        }

        return $this->update(['role' => Group::ROLE_ADMIN]);
    }

    /**
     * Demote to regular member.
     */
    public function demote(): bool
    {
        if ($this->role === Group::ROLE_OWNER) {
            return false;
        }

        return $this->update(['role' => Group::ROLE_MEMBER]);
    }

    /**
     * Check if member is currently muted.
     */
    public function isMuted(): bool
    {
        if (!$this->is_muted) {
            return false;
        }

        if ($this->muted_until && $this->muted_until->isPast()) {
            $this->unmute();
            return false;
        }

        return true;
    }
}
