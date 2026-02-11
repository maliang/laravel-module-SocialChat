<?php

namespace Modules\SocialChat\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\RealtimeMsg\Models\Conversation;
use Modules\RealtimeMsg\Services\ConversationService;
use Modules\SocialChat\Events\FriendRemoved;
use Modules\SocialChat\Events\FriendRequestAccepted;
use Modules\SocialChat\Events\FriendRequestSent;
use Modules\SocialChat\Models\FriendRequest;
use Modules\SocialChat\Models\Friendship;

class FriendshipService
{
    public function __construct(
        private ConversationService $conversationService
    ) {}

    /**
     * Send a friend request.
     */
    public function sendRequest(int $fromUserId, int $toUserId, ?string $message = null): FriendRequest
    {
        // Check if already friends
        if ($this->isFriend($fromUserId, $toUserId)) {
            throw new \Exception('Already friends');
        }

        // Check if request already exists
        $existing = FriendRequest::where('from_user_id', $fromUserId)
            ->where('to_user_id', $toUserId)
            ->where('status', FriendRequest::STATUS_PENDING)
            ->first();

        if ($existing) {
            throw new \Exception('Friend request already sent');
        }

        $request = FriendRequest::create([
            'from_user_id' => $fromUserId,
            'to_user_id' => $toUserId,
            'message' => $message,
            'status' => FriendRequest::STATUS_PENDING,
        ]);

        event(new FriendRequestSent($request));

        return $request;
    }

    /**
     * Accept a friend request and create friendship.
     */
    public function acceptRequest(FriendRequest $request): Friendship
    {
        if (!$request->isPending()) {
            throw new \Exception('Request is not pending');
        }

        return DB::transaction(function () use ($request) {
            // Mark request as accepted
            $request->accept();

            // Create conversation
            $conversation = $this->conversationService->createConversation(
                'private',
                [$request->from_user_id, $request->to_user_id]
            );

            // Create bidirectional friendship
            $friendship1 = Friendship::create([
                'user_id' => $request->from_user_id,
                'friend_id' => $request->to_user_id,
                'conversation_id' => $conversation->id,
            ]);

            Friendship::create([
                'user_id' => $request->to_user_id,
                'friend_id' => $request->from_user_id,
                'conversation_id' => $conversation->id,
            ]);

            event(new FriendRequestAccepted($request, $friendship1));

            return $friendship1;
        });
    }

    /**
     * Reject a friend request.
     */
    public function rejectRequest(FriendRequest $request): void
    {
        if (!$request->isPending()) {
            throw new \Exception('Request is not pending');
        }

        $request->reject();
    }

    /**
     * Remove a friend (delete bidirectional relationship).
     */
    public function removeFriend(int $userId, int $friendId): void
    {
        DB::transaction(function () use ($userId, $friendId) {
            $friendship = Friendship::where('user_id', $userId)
                ->where('friend_id', $friendId)
                ->first();

            if (!$friendship) {
                throw new \Exception('Friendship not found');
            }

            // Delete both directions
            Friendship::where('user_id', $userId)->where('friend_id', $friendId)->delete();
            Friendship::where('user_id', $friendId)->where('friend_id', $userId)->delete();

            event(new FriendRemoved($userId, $friendId));
        });
    }

    /**
     * Get user's friends list.
     */
    public function getFriends(int $userId, ?string $groupName = null): Collection
    {
        $query = Friendship::forUser($userId)
            ->notBlocked()
            ->with(['friend', 'conversation']);

        if ($groupName) {
            $query->where('group_name', $groupName);
        }

        return $query->orderBy('is_pinned', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get();
    }

    /**
     * Get pending friend requests for a user.
     */
    public function getPendingRequests(int $userId): Collection
    {
        return FriendRequest::forUser($userId)
            ->pending()
            ->with('fromUser')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Check if two users are friends.
     */
    public function isFriend(int $userId, int $friendId): bool
    {
        return Friendship::where('user_id', $userId)
            ->where('friend_id', $friendId)
            ->exists();
    }

    /**
     * Get or create private conversation between friends.
     */
    public function getOrCreateConversation(int $userId, int $friendId): Conversation
    {
        $friendship = Friendship::where('user_id', $userId)
            ->where('friend_id', $friendId)
            ->first();

        if (!$friendship) {
            throw new \Exception('Not friends');
        }

        if ($friendship->conversation_id) {
            return $friendship->conversation;
        }

        // Create conversation if not exists
        $conversation = $this->conversationService->createConversation(
            'private',
            [$userId, $friendId]
        );

        // Update both friendships
        Friendship::where('user_id', $userId)->where('friend_id', $friendId)
            ->update(['conversation_id' => $conversation->id]);
        Friendship::where('user_id', $friendId)->where('friend_id', $userId)
            ->update(['conversation_id' => $conversation->id]);

        return $conversation;
    }
}
