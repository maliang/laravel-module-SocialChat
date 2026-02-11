<?php

namespace Modules\SocialChat\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\SocialChat\Services\FriendshipService;

class FriendController extends Controller
{
    public function __construct(
        private FriendshipService $friendshipService
    ) {}

    /**
     * Get friends list.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $groupName = $request->query('group_name');

        $friends = $this->friendshipService->getFriends($userId, $groupName);

        return response()->json([
            'data' => $friends,
        ]);
    }

    /**
     * Get friend details.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;

        $friendship = \Modules\SocialChat\Models\Friendship::where('user_id', $userId)
            ->where('friend_id', $id)
            ->with(['friend', 'conversation'])
            ->firstOrFail();

        return response()->json([
            'data' => $friendship,
        ]);
    }

    /**
     * Delete a friend.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;

        $this->friendshipService->removeFriend($userId, $id);

        return response()->json([
            'message' => 'Friend removed successfully',
        ]);
    }

    /**
     * Update friend remark.
     */
    public function updateRemark(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'remark' => 'nullable|string|max:64',
        ]);

        $userId = $request->user()->id;

        $friendship = \Modules\SocialChat\Models\Friendship::where('user_id', $userId)
            ->where('friend_id', $id)
            ->firstOrFail();

        $friendship->setRemark($request->input('remark'));

        return response()->json([
            'message' => 'Remark updated successfully',
            'data' => $friendship->fresh(),
        ]);
    }

    /**
     * Toggle block status.
     */
    public function toggleBlock(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;

        $friendship = \Modules\SocialChat\Models\Friendship::where('user_id', $userId)
            ->where('friend_id', $id)
            ->firstOrFail();

        if ($friendship->is_blocked) {
            $friendship->unblock();
        } else {
            $friendship->block();
        }

        return response()->json([
            'message' => 'Block status updated successfully',
            'data' => $friendship->fresh(),
        ]);
    }

    /**
     * Toggle mute status.
     */
    public function toggleMute(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;

        $friendship = \Modules\SocialChat\Models\Friendship::where('user_id', $userId)
            ->where('friend_id', $id)
            ->firstOrFail();

        if ($friendship->is_muted) {
            $friendship->unmute();
        } else {
            $friendship->mute();
        }

        return response()->json([
            'message' => 'Mute status updated successfully',
            'data' => $friendship->fresh(),
        ]);
    }

    /**
     * Toggle pin status.
     */
    public function togglePin(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;

        $friendship = \Modules\SocialChat\Models\Friendship::where('user_id', $userId)
            ->where('friend_id', $id)
            ->firstOrFail();

        if ($friendship->is_pinned) {
            $friendship->unpin();
        } else {
            $friendship->pin();
        }

        return response()->json([
            'message' => 'Pin status updated successfully',
            'data' => $friendship->fresh(),
        ]);
    }
}
