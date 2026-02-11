<?php

namespace Modules\SocialChat\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Lartrix\Controllers\CrudController;
use Modules\SocialChat\Models\Friendship;

class FriendshipController extends CrudController
{
    protected string $model = Friendship::class;

    protected function getListQuery()
    {
        return Friendship::with(['user', 'friend'])
            ->orderBy('created_at', 'desc');
    }

    protected function getSchema(): array
    {
        return [
            'columns' => [
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'user.name', 'title' => 'User', 'width' => 150],
                ['key' => 'friend.name', 'title' => 'Friend', 'width' => 150],
                ['key' => 'remark', 'title' => 'Remark', 'width' => 150],
                ['key' => 'group_name', 'title' => 'Group', 'width' => 120],
                ['key' => 'is_blocked', 'title' => 'Blocked', 'width' => 100],
                ['key' => 'is_muted', 'title' => 'Muted', 'width' => 100],
                ['key' => 'is_pinned', 'title' => 'Pinned', 'width' => 100],
                ['key' => 'created_at', 'title' => 'Created At', 'width' => 180],
            ],
            'actions' => [
                ['type' => 'view', 'label' => 'View'],
            ],
        ];
    }

    /**
     * Disable create action.
     */
    public function store(Request $request)
    {
        return response()->json([
            'message' => 'Creating friendships via admin panel is not allowed',
        ], 403);
    }

    /**
     * Disable update action.
     */
    public function update(Request $request, $id)
    {
        return response()->json([
            'message' => 'Updating friendships via admin panel is not allowed',
        ], 403);
    }

    /**
     * Disable delete action.
     */
    public function destroy($id)
    {
        return response()->json([
            'message' => 'Deleting friendships via admin panel is not allowed',
        ], 403);
    }
}
