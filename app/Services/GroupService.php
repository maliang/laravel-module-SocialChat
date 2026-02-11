<?php

namespace Modules\SocialChat\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\RealtimeMsg\Models\Conversation;
use Modules\RealtimeMsg\Services\ConversationService;
use Modules\SocialChat\Events\GroupCreated;
use Modules\SocialChat\Events\GroupDisbanded;
use Modules\SocialChat\Events\GroupMemberJoined;
use Modules\SocialChat\Events\GroupMemberLeft;
use Modules\SocialChat\Events\GroupMemberRemoved;
use Modules\SocialChat\Models\Group;
use Modules\SocialChat\Models\GroupMember;
use Modules\SocialChat\Models\GroupRequest;

class GroupService
{
    public function __construct(
        private ConversationService $conversationService
    ) {}

    /**
     * Create a new group.
     */
    public function createGroup(int $ownerId, string $name, array $options = []): Group
    {
        return DB::transaction(function () use ($ownerId, $name, $options) {
            // Create conversation
            $conversation = $this->conversationService->createConversation('group', [$ownerId]);

            // Create group
            $group = Group::create([
                'name' => $name,
                'avatar' => $options['avatar'] ?? null,
                'description' => $options['description'] ?? null,
                'owner_id' => $ownerId,
                'conversation_id' => $conversation->id,
                'max_members' => $options['max_members'] ?? config('socialchat.group.default_max_members', 200),
                'join_mode' => $options['join_mode'] ?? Group::JOIN_MODE_APPROVAL,
                'settings' => $options['settings'] ?? null,
                'member_count' => 1,
            ]);

            // Add owner as member
            GroupMember::create([
                'group_id' => $group->id,
                'user_id' => $ownerId,
                'role' => Group::ROLE_OWNER,
                'joined_at' => now(),
            ]);

            event(new GroupCreated($group));

            return $group;
        });
    }

    /**
     * Disband a group.
     */
    public function disbandGroup(Group $group, int $operatorId): void
    {
        if (!$group->isOwner($operatorId)) {
            throw new \Exception('Only owner can disband group');
        }

        DB::transaction(function () use ($group) {
            $group->update(['status' => Group::STATUS_DISBANDED]);
            $group->delete();

            event(new GroupDisbanded($group));
        });
    }

    /**
     * Request to join a group.
     */
    public function requestJoin(Group $group, int $userId, ?string $message = null): ?GroupRequest
    {
        if (!$group->canJoin($userId)) {
            throw new \Exception('Cannot join this group');
        }

        // For open groups, join directly
        if ($group->join_mode === Group::JOIN_MODE_OPEN) {
            $this->inviteUser($group, $userId, $group->owner_id);
            return null;
        }

        // Check if request already exists
        $existing = GroupRequest::where('group_id', $group->id)
            ->where('user_id', $userId)
            ->where('status', GroupRequest::STATUS_PENDING)
            ->first();

        if ($existing) {
            throw new \Exception('Request already sent');
        }

        return GroupRequest::create([
            'group_id' => $group->id,
            'user_id' => $userId,
            'message' => $message,
            'status' => GroupRequest::STATUS_PENDING,
        ]);
    }

    /**
     * Handle a join request.
     */
    public function handleRequest(GroupRequest $request, bool $approve, int $handlerId): void
    {
        if (!$request->isPending()) {
            throw new \Exception('Request is not pending');
        }

        $group = $request->group;

        if (!$group->isAdmin($handlerId)) {
            throw new \Exception('Only admins can handle requests');
        }

        if ($approve) {
            DB::transaction(function () use ($request, $handlerId) {
                $request->approve($handlerId);
                $this->inviteUser($request->group, $request->user_id, $handlerId);
            });
        } else {
            $request->reject($handlerId);
        }
    }

    /**
     * Invite a user to join the group.
     */
    public function inviteUser(Group $group, int $userId, int $inviterId): GroupMember
    {
        if (!$group->canJoin($userId)) {
            throw new \Exception('User cannot join this group');
        }

        return DB::transaction(function () use ($group, $userId, $inviterId) {
            $member = GroupMember::create([
                'group_id' => $group->id,
                'user_id' => $userId,
                'role' => Group::ROLE_MEMBER,
                'invited_by' => $inviterId,
                'joined_at' => now(),
            ]);

            $group->incrementMemberCount();

            // Add to conversation
            $this->conversationService->addParticipant($group->conversation_id, $userId);

            event(new GroupMemberJoined($group, $member));

            return $member;
        });
    }

    /**
     * Remove a member from the group.
     */
    public function removeMember(Group $group, int $userId, int $operatorId): void
    {
        if (!$group->isAdmin($operatorId)) {
            throw new \Exception('Only admins can remove members');
        }

        if ($group->isOwner($userId)) {
            throw new \Exception('Cannot remove owner');
        }

        $member = GroupMember::where('group_id', $group->id)
            ->where('user_id', $userId)
            ->first();

        if (!$member) {
            throw new \Exception('Member not found');
        }

        DB::transaction(function () use ($group, $member) {
            $member->update(['is_blocked' => true]);
            $group->decrementMemberCount();

            // Remove from conversation
            $this->conversationService->removeParticipant($group->conversation_id, $member->user_id);

            event(new GroupMemberRemoved($group, $member));
        });
    }

    /**
     * Leave a group.
     */
    public function leaveGroup(Group $group, int $userId): void
    {
        if ($group->isOwner($userId)) {
            throw new \Exception('Owner cannot leave group. Transfer ownership or disband group.');
        }

        $member = GroupMember::where('group_id', $group->id)
            ->where('user_id', $userId)
            ->first();

        if (!$member) {
            throw new \Exception('Not a member');
        }

        DB::transaction(function () use ($group, $member) {
            $member->delete();
            $group->decrementMemberCount();

            // Remove from conversation
            $this->conversationService->removeParticipant($group->conversation_id, $member->user_id);

            event(new GroupMemberLeft($group, $member));
        });
    }

    /**
     * Set or remove admin role.
     */
    public function setAdmin(Group $group, int $userId, bool $isAdmin, int $operatorId): void
    {
        if (!$group->isOwner($operatorId)) {
            throw new \Exception('Only owner can set admins');
        }

        $member = GroupMember::where('group_id', $group->id)
            ->where('user_id', $userId)
            ->first();

        if (!$member) {
            throw new \Exception('Member not found');
        }

        if ($member->isOwner()) {
            throw new \Exception('Cannot change owner role');
        }

        if ($isAdmin) {
            $member->promote();
        } else {
            $member->demote();
        }
    }

    /**
     * Transfer group ownership.
     */
    public function transferOwnership(Group $group, int $newOwnerId, int $currentOwnerId): void
    {
        if (!$group->isOwner($currentOwnerId)) {
            throw new \Exception('Only owner can transfer ownership');
        }

        if (!$group->isMember($newOwnerId)) {
            throw new \Exception('New owner must be a member');
        }

        DB::transaction(function () use ($group, $newOwnerId, $currentOwnerId) {
            // Update group owner
            $group->update(['owner_id' => $newOwnerId]);

            // Update old owner to admin
            GroupMember::where('group_id', $group->id)
                ->where('user_id', $currentOwnerId)
                ->update(['role' => Group::ROLE_ADMIN]);

            // Update new owner
            GroupMember::where('group_id', $group->id)
                ->where('user_id', $newOwnerId)
                ->update(['role' => Group::ROLE_OWNER]);
        });
    }

    /**
     * Get user's groups.
     */
    public function getUserGroups(int $userId): Collection
    {
        return Group::active()
            ->whereHas('members', function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->where('is_blocked', false);
            })
            ->with(['owner', 'conversation'])
            ->orderBy('updated_at', 'desc')
            ->get();
    }

    /**
     * Get group members.
     */
    public function getMembers(Group $group): Collection
    {
        return $group->members()
            ->active()
            ->with('user')
            ->orderBy('role')
            ->orderBy('joined_at')
            ->get();
    }
}
