<?php

namespace Modules\SocialChat\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Lartrix\Controllers\CrudController;
use Modules\SocialChat\Models\Group;

class GroupController extends CrudController
{
    protected string $model = Group::class;

    protected function getListQuery()
    {
        return Group::with(['owner'])
            ->withCount('members')
            ->orderBy('created_at', 'desc');
    }

    protected function getSchema(): array
    {
        return [
            'columns' => [
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'name', 'title' => 'Group Name', 'width' => 200],
                ['key' => 'owner.name', 'title' => 'Owner', 'width' => 150],
                ['key' => 'member_count', 'title' => 'Members', 'width' => 100],
                ['key' => 'max_members', 'title' => 'Max Members', 'width' => 120],
                ['key' => 'join_mode', 'title' => 'Join Mode', 'width' => 120],
                ['key' => 'status', 'title' => 'Status', 'width' => 100],
                ['key' => 'created_at', 'title' => 'Created At', 'width' => 180],
            ],
            'actions' => [
                ['type' => 'view', 'label' => 'View'],
                ['type' => 'custom', 'label' => 'View Members', 'action' => 'viewMembers'],
                ['type' => 'custom', 'label' => 'Disband', 'action' => 'disband', 'confirm' => true],
            ],
        ];
    }

    /**
     * Disband a group.
     */
    public function disband(Request $request, int $id): JsonResponse
    {
        $group = Group::findOrFail($id);

        $group->update(['status' => Group::STATUS_DISBANDED]);
        $group->delete();

        return response()->json([
            'message' => 'Group disbanded successfully',
        ]);
    }

    /**
     * Get group members.
     */
    public function viewMembers(Request $request, int $id): JsonResponse
    {
        $group = Group::with(['members.user'])->findOrFail($id);

        return response()->json([
            'data' => $group->members,
        ]);
    }
}
