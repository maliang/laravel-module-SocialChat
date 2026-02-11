<?php

namespace Modules\SocialChat\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\SocialChat\Models\Group;
use Modules\SocialChat\Services\GroupService;

class GroupController extends Controller
{
    public function __construct(
        private GroupService $groupService
    ) {}

    /**
     * Get user's groups.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $groups = $this->groupService->getUserGroups($userId);

        return response()->json([
            'data' => $groups,
        ]);
    }

    /**
     * Create a new group.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|min:2|max:64',
            'avatar' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'max_members' => 'nullable|integer|min:2|max:2000',
            'join_mode' => 'nullable|in:open,approval,invite_only',
        ]);

        $userId = $request->user()->id;

        $group = $this->groupService->createGroup(
            $userId,
            $request->input('name'),
            $request->only(['avatar', 'description', 'max_members', 'join_mode'])
        );

        return response()->json([
            'message' => 'Group created successfully',
            'data' => $group,
        ], 201);
    }

    /**
     * Get group details.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $group = Group::with(['owner', 'conversation'])
            ->findOrFail($id);

        return response()->json([
            'data' => $group,
        ]);
    }

    /**
     * Update group information.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string|min:2|max:64',
            'avatar' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'join_mode' => 'sometimes|in:open,approval,invite_only',
        ]);

        $userId = $request->user()->id;
        $group = Group::findOrFail($id);

        if (!$group->isOwner($userId) && !$group->isAdmin($userId)) {
            return response()->json([
                'message' => 'Only admins can update group information',
            ], 403);
        }

        $group->update($request->only(['name', 'avatar', 'description', 'join_mode']));

        return response()->json([
            'message' => 'Group updated successfully',
            'data' => $group->fresh(),
        ]);
    }

    /**
     * Disband a group.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;
        $group = Group::findOrFail($id);

        try {
            $this->groupService->disbandGroup($group, $userId);

            return response()->json([
                'message' => 'Group disbanded successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }
    }

    /**
     * Leave a group.
     */
    public function leave(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;
        $group = Group::findOrFail($id);

        try {
            $this->groupService->leaveGroup($group, $userId);

            return response()->json([
                'message' => 'Left group successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Toggle group mute status.
     */
    public function toggleMute(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;
        $group = Group::findOrFail($id);

        if (!$group->isOwner($userId) && !$group->isAdmin($userId)) {
            return response()->json([
                'message' => 'Only admins can mute the group',
            ], 403);
        }

        $group->update(['is_muted' => !$group->is_muted]);

        return response()->json([
            'message' => 'Group mute status updated',
            'data' => $group->fresh(),
        ]);
    }
}
