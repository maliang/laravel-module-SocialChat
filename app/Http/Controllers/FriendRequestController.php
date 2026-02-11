<?php

namespace Modules\SocialChat\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\SocialChat\Models\FriendRequest;
use Modules\SocialChat\Services\FriendshipService;

class FriendRequestController extends Controller
{
    public function __construct(
        private FriendshipService $friendshipService
    ) {}

    /**
     * Get received friend requests.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $requests = $this->friendshipService->getPendingRequests($userId);

        return response()->json([
            'data' => $requests,
        ]);
    }

    /**
     * Get sent friend requests.
     */
    public function sent(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $requests = FriendRequest::where('from_user_id', $userId)
            ->pending()
            ->with('toUser')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $requests,
        ]);
    }

    /**
     * Send a friend request.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'to_user_id' => 'required|integer|exists:users,id',
            'message' => 'nullable|string|max:255',
        ]);

        $userId = $request->user()->id;

        if ($userId == $request->input('to_user_id')) {
            return response()->json([
                'message' => 'Cannot send friend request to yourself',
            ], 422);
        }

        try {
            $friendRequest = $this->friendshipService->sendRequest(
                $userId,
                $request->input('to_user_id'),
                $request->input('message')
            );

            return response()->json([
                'message' => 'Friend request sent successfully',
                'data' => $friendRequest,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Accept a friend request.
     */
    public function accept(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;

        $friendRequest = FriendRequest::where('id', $id)
            ->where('to_user_id', $userId)
            ->firstOrFail();

        try {
            $friendship = $this->friendshipService->acceptRequest($friendRequest);

            return response()->json([
                'message' => 'Friend request accepted',
                'data' => $friendship,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Reject a friend request.
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;

        $friendRequest = FriendRequest::where('id', $id)
            ->where('to_user_id', $userId)
            ->firstOrFail();

        try {
            $this->friendshipService->rejectRequest($friendRequest);

            return response()->json([
                'message' => 'Friend request rejected',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
