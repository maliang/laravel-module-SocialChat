<?php

namespace Modules\SocialChat\Handlers;

use Modules\RealtimeMsg\Contracts\ConversationHandler;
use Modules\RealtimeMsg\Contracts\Messageable;
use Modules\RealtimeMsg\Models\Conversation;
use Modules\RealtimeMsg\Models\Message;
use Modules\SocialChat\Models\Friendship;
use Modules\SocialChat\Models\GroupMember;
use Modules\SocialChat\Services\FriendshipService;
use Modules\SocialChat\Services\GroupService;

class SocialChatHandler implements ConversationHandler
{
    public function __construct(
        private FriendshipService $friendshipService,
        private GroupService $groupService
    ) {}

    /**
     * Get the conversation type this handler manages.
     */
    public function getType(): string
    {
        return 'social';
    }

    /**
     * Hook executed before a message is sent.
     */
    public function beforeMessageSend(Conversation $conversation, Messageable $sender, array $data): bool
    {
        $senderId = $sender->getMessageableId();

        // Handle private chat
        if ($conversation->type === 'private') {
            return $this->validatePrivateMessage($conversation, $senderId);
        }

        // Handle group chat
        if ($conversation->type === 'group') {
            return $this->validateGroupMessage($conversation, $senderId);
        }

        return true;
    }

    /**
     * Hook executed after a message is successfully sent.
     */
    public function afterMessageSend(Conversation $conversation, Message $message): void
    {
        // TODO: Send push notifications
        // TODO: Update conversation last_message_at
        // TODO: Trigger any analytics or logging
    }

    /**
     * Hook executed before a participant joins the conversation.
     */
    public function beforeParticipantJoin(Conversation $conversation, Messageable $participant): bool
    {
        $participantId = $participant->getMessageableId();

        // For group conversations, check if user is a member
        if ($conversation->type === 'group') {
            $group = \Modules\SocialChat\Models\Group::where('conversation_id', $conversation->id)->first();
            
            if (!$group) {
                return false;
            }

            return $group->isMember($participantId);
        }

        return true;
    }

    /**
     * Hook executed after a participant leaves the conversation.
     */
    public function afterParticipantLeave(Conversation $conversation, Messageable $participant): void
    {
        // For group conversations, update member count
        if ($conversation->type === 'group') {
            $group = \Modules\SocialChat\Models\Group::where('conversation_id', $conversation->id)->first();
            
            if ($group) {
                $group->decrementMemberCount();
            }
        }
    }

    /**
     * Validate private message sending.
     */
    private function validatePrivateMessage(Conversation $conversation, int $senderId): bool
    {
        // Get the other participant
        $participants = $conversation->participants()->pluck('messageable_id')->toArray();
        $otherUserId = collect($participants)->first(fn($id) => $id !== $senderId);

        if (!$otherUserId) {
            return false;
        }

        // Check if they are friends
        $friendship = Friendship::where('user_id', $senderId)
            ->where('friend_id', $otherUserId)
            ->first();

        if (!$friendship) {
            return false;
        }

        // Check if blocked
        if ($friendship->is_blocked) {
            return false;
        }

        return true;
    }

    /**
     * Validate group message sending.
     */
    private function validateGroupMessage(Conversation $conversation, int $senderId): bool
    {
        $group = \Modules\SocialChat\Models\Group::where('conversation_id', $conversation->id)->first();

        if (!$group) {
            return false;
        }

        // Check if user is a member
        $member = GroupMember::where('group_id', $group->id)
            ->where('user_id', $senderId)
            ->first();

        if (!$member) {
            return false;
        }

        // Check if member is blocked
        if ($member->is_blocked) {
            return false;
        }

        // Check if member is muted
        if ($member->isMuted()) {
            return false;
        }

        // Check if group is in global mute mode (only admins can send)
        if ($group->is_muted && !$member->isAdmin()) {
            return false;
        }

        return true;
    }
}
