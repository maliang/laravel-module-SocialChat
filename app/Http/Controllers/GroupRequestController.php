<?php

namespace Modules\SocialChat\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\SocialChat\Models\Group;
use Modules\SocialChat\Models\GroupRequest;
use Modules\SocialChat\Services\GroupService;

class GroupRequestController extends Controller
{
    public function __construct(
        private GroupService $groupService
    ) {}

    /**
     * Get join requests for a group.
     */
    public function index(Request $request, int $groupId): JsonResponse
    {
        $userId = $request->user()->id;
        $group = Group::findOrFail($groupId);

        if (!$group->isAdmin($userId)) {
            return response()->json([
                'message' => 'Only admins can view join requests',
            ], 403);
        }

        $requests = GroupRequest::forGroup($groupId)
            ->pending()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $requests,
        ]);
    }

    /**
     * Request to join a group.
     */
    public function store(Request $request, int $groupId): JsonResponse
    {
        $request->validate([
            'message' => 'nullable|string|max:255',
        ]);

        $userId = $request->user()->id;
        $group = Group::findOrFail($groupId);

        try {
            $groupRequest = $this->groupService->requestJoin(
                $group,
                $userId,
                $request->input('message')
            );

            if ($groupRequest === null) {
                return response()->json([
                    'message' => 'Joined group successfully',
                ]);
            }

            return response()->json([
                'message' => 'Join request sent successfully',
                'data' => $groupRequest,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Approve a join request.
     */
    public function approve(Request $request, int $groupId, int $id): JsonResponse
    {
        $userId = $request->user()->id;
        $groupRequest = GroupRequest::where('id', $id)
            ->where('group_id', $groupId)
            ->firstOrFail();

        try {
            $this->groupService->handleRequest($groupRequest, true, $userId);

            return response()->json([
                'message' => 'Join request approved',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }
    }

    /**
     * Reject a join request.
     */
    public function reject(Request $request, int $groupId, int $id): JsonResponse
    {
        $userId = $request->user()->id;
        $groupRequest = GroupRequest::where('id', $id)
            ->where('group_id', $groupId)
            ->firstOrFail();

        try {
            $this->groupService->handleRequest($groupRequest, false, $userId);

            return response()->json([
                'message' => 'Join request rejected',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }
    }
}
