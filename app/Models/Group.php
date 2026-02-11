<?php

namespace Modules\SocialChat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\RealtimeMsg\Models\Conversation;

class Group extends Model
{
    use SoftDeletes;

    protected $table = 'sc_groups';

    const JOIN_MODE_OPEN = 'open';
    const JOIN_MODE_APPROVAL = 'approval';
    const JOIN_MODE_INVITE_ONLY = 'invite_only';

    const ROLE_OWNER = 'owner';
    const ROLE_ADMIN = 'admin';
    const ROLE_MEMBER = 'member';

    const STATUS_ACTIVE = 'active';
    const STATUS_DISBANDED = 'disbanded';

    protected $fillable = [
        'name',
        'avatar',
        'description',
        'owner_id',
        'conversation_id',
        'member_count',
        'max_members',
        'join_mode',
        'is_muted',
        'status',
        'settings',
    ];

    protected $casts = [
        'is_muted' => 'boolean',
        'settings' => 'array',
    ];

    /**
     * Get the owner of the group.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'owner_id');
    }

    /**
     * Get all members of the group.
     */
    public function members(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    /**
     * Get active members (not blocked).
     */
    public function activeMembers(): HasMany
    {
        return $this->hasMany(GroupMember::class)->where('is_blocked', false);
    }

    /**
     * Get admin members.
     */
    public function admins(): HasMany
    {
        return $this->hasMany(GroupMember::class)->whereIn('role', [self::ROLE_OWNER, self::ROLE_ADMIN]);
    }

    /**
     * Get the conversation for this group.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Get join requests for this group.
     */
    public function requests(): HasMany
    {
        return $this->hasMany(GroupRequest::class);
    }

    /**
     * Scope: Get active groups.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Check if user is the owner.
     */
    public function isOwner(int $userId): bool
    {
        return $this->owner_id === $userId;
    }

    /**
     * Check if user is an admin.
     */
    public function isAdmin(int $userId): bool
    {
        return $this->members()
            ->where('user_id', $userId)
            ->whereIn('role', [self::ROLE_OWNER, self::ROLE_ADMIN])
            ->exists();
    }

    /**
     * Check if user is a member.
     */
    public function isMember(int $userId): bool
    {
        return $this->members()
            ->where('user_id', $userId)
            ->where('is_blocked', false)
            ->exists();
    }

    /**
     * Check if user can join the group.
     */
    public function canJoin(int $userId): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        if ($this->member_count >= $this->max_members) {
            return false;
        }

        if ($this->isMember($userId)) {
            return false;
        }

        return true;
    }

    /**
     * Increment member count.
     */
    public function incrementMemberCount(): void
    {
        $this->increment('member_count');
    }

    /**
     * Decrement member count.
     */
    public function decrementMemberCount(): void
    {
        $this->decrement('member_count');
    }
}
