<?php

namespace Modules\SocialChat\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\RealtimeMsg\Models\Conversation;
use Modules\SocialChat\Services\FriendshipService;

class ChatController extends Controller
{
    public function __construct(
        private FriendshipService $friendshipService
    ) {}

    /**
     * Get all conversations (friends + groups).
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        // Get conversations where user is a participant
        $conversations = Conversation::whereHas('participants', function ($query) use ($userId) {
            $query->where('messageable_id', $userId);
        })
        ->with(['lastMessage', 'participants'])
        ->orderBy('updated_at', 'desc')
        ->get();

        return response()->json([
            'data' => $conversations,
        ]);
    }

    /**
     * Get messages for a conversation.
     */
    public function messages(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'limit' => 'nullable|integer|min:1|max:100',
            'before_id' => 'nullable|integer',
        ]);

        $userId = $request->user()->id;
        $conversation = Conversation::findOrFail($id);

        // Check if user is a participant
        $isParticipant = $conversation->participants()
            ->where('messageable_id', $userId)
            ->exists();

        if (!$isParticipant) {
            return response()->json([
                'message' => 'You are not a participant in this conversation',
            ], 403);
        }

        $query = $conversation->messages()
            ->with(['sender'])
            ->orderBy('created_at', 'desc');

        if ($request->has('before_id')) {
            $query->where('id', '<', $request->input('before_id'));
        }

        $limit = $request->input('limit', 50);
        $messages = $query->limit($limit)->get();

        return response()->json([
            'data' => $messages,
        ]);
    }

    /**
     * Send a message to a conversation.
     */
    public function sendMessage(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'content' => 'required|string|max:5000',
            'type' => 'nullable|in:text,image,file,audio,video',
            'attachments' => 'nullable|array',
        ]);

        $userId = $request->user()->id;
        $conversation = Conversation::findOrFail($id);

        // Check if user is a participant
        $isParticipant = $conversation->participants()
            ->where('messageable_id', $userId)
            ->exists();

        if (!$isParticipant) {
            return response()->json([
                'message' => 'You are not a participant in this conversation',
            ], 403);
        }

        // TODO: Use MessagingService to send message
        // For now, return a placeholder response
        return response()->json([
            'message' => 'Message sent successfully',
        ], 201);
    }

    /**
     * Get or create private conversation with a friend.
     */
    public function getPrivateConversation(Request $request, int $friendId): JsonResponse
    {
        $userId = $request->user()->id;

        try {
            $conversation = $this->friendshipService->getOrCreateConversation($userId, $friendId);

            return response()->json([
                'data' => $conversation,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
