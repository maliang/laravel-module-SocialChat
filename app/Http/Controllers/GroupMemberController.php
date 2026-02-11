<?php

namespace Modules\SocialChat\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\SocialChat\Models\Group;
use Modules\SocialChat\Services\GroupService;

class GroupMemberController extends Controller
{
    public function __construct(
        private GroupService $groupService
    ) {}

    /**
     * Get group members.
     */
    public function index(Request $request, int $groupId): JsonResponse
    {
        $group = Group::findOrFail($groupId);

        $members = $this->groupService->getMembers($group);

        return response()->json([
            'data' => $members,
        ]);
    }

    /**
     * Invite a user to the group.
     */
    public function store(Request $request, int $groupId): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $userId = $request->user()->id;
        $group = Group::findOrFail($groupId);

        if (!$group->isAdmin($userId)) {
            return response()->json([
                'message' => 'Only admins can invite members',
            ], 403);
        }

        try {
            $member = $this->groupService->inviteUser(
                $group,
                $request->input('user_id'),
                $userId
            );

            return response()->json([
                'message' => 'User invited successfully',
                'data' => $member,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Remove a member from the group.
     */
    public function destroy(Request $request, int $groupId, int $userId): JsonResponse
    {
        $operatorId = $request->user()->id;
        $group = Group::findOrFail($groupId);

        try {
            $this->groupService->removeMember($group, $userId, $operatorId);

            return response()->json([
                'message' => 'Member removed successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }
    }

    /**
     * Toggle admin status for a member.
     */
    public function toggleAdmin(Request $request, int $groupId, int $userId): JsonResponse
    {
        $request->validate([
            'is_admin' => 'required|boolean',
        ]);

        $operatorId = $request->user()->id;
        $group = Group::findOrFail($groupId);

        try {
            $this->groupService->setAdmin(
                $group,
                $userId,
                $request->input('is_admin'),
                $operatorId
            );

            return response()->json([
                'message' => 'Admin status updated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }
    }

    /**
     * Mute a member.
     */
    public function mute(Request $request, int $groupId, int $userId): JsonResponse
    {
        $request->validate([
            'muted_until' => 'nullable|date',
        ]);

        $operatorId = $request->user()->id;
        $group = Group::findOrFail($groupId);

        if (!$group->isAdmin($operatorId)) {
            return response()->json([
                'message' => 'Only admins can mute members',
            ], 403);
        }

        $member = \Modules\SocialChat\Models\GroupMember::where('group_id', $groupId)
            ->where('user_id', $userId)
            ->firstOrFail();

        $mutedUntil = $request->input('muted_until') 
            ? new \DateTime($request->input('muted_until')) 
            : null;

        $member->mute($mutedUntil);

        return response()->json([
            'message' => 'Member muted successfully',
            'data' => $member->fresh(),
        ]);
    }

    /**
     * Transfer group ownership.
     */
    public function transfer(Request $request, int $groupId): JsonResponse
    {
        $request->validate([
            'new_owner_id' => 'required|integer|exists:users,id',
        ]);

        $currentOwnerId = $request->user()->id;
        $group = Group::findOrFail($groupId);

        try {
            $this->groupService->transferOwnership(
                $group,
                $request->input('new_owner_id'),
                $currentOwnerId
            );

            return response()->json([
                'message' => 'Ownership transferred successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }
    }
}
