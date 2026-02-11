<?php

use Illuminate\Support\Facades\Route;
use Modules\SocialChat\Http\Controllers\ChatController;
use Modules\SocialChat\Http\Controllers\FriendController;
use Modules\SocialChat\Http\Controllers\FriendRequestController;
use Modules\SocialChat\Http\Controllers\GroupController;
use Modules\SocialChat\Http\Controllers\GroupMemberController;
use Modules\SocialChat\Http\Controllers\GroupRequestController;

Route::prefix('api/social')->middleware(['auth:sanctum'])->group(function () {
    // Friends
    Route::get('friends', [FriendController::class, 'index']);
    Route::get('friends/{id}', [FriendController::class, 'show']);
    Route::delete('friends/{id}', [FriendController::class, 'destroy']);
    Route::put('friends/{id}/remark', [FriendController::class, 'updateRemark']);
    Route::put('friends/{id}/block', [FriendController::class, 'toggleBlock']);
    Route::put('friends/{id}/mute', [FriendController::class, 'toggleMute']);
    Route::put('friends/{id}/pin', [FriendController::class, 'togglePin']);
    
    // Friend Requests
    Route::get('friend-requests', [FriendRequestController::class, 'index']);
    Route::get('friend-requests/sent', [FriendRequestController::class, 'sent']);
    Route::post('friend-requests', [FriendRequestController::class, 'store']);
    Route::post('friend-requests/{id}/accept', [FriendRequestController::class, 'accept']);
    Route::post('friend-requests/{id}/reject', [FriendRequestController::class, 'reject']);
    
    // Groups
    Route::apiResource('groups', GroupController::class);
    Route::post('groups/{id}/leave', [GroupController::class, 'leave']);
    Route::put('groups/{id}/mute', [GroupController::class, 'toggleMute']);
    
    // Group Members
    Route::get('groups/{groupId}/members', [GroupMemberController::class, 'index']);
    Route::post('groups/{groupId}/members', [GroupMemberController::class, 'store']);
    Route::delete('groups/{groupId}/members/{userId}', [GroupMemberController::class, 'destroy']);
    Route::put('groups/{groupId}/members/{userId}/admin', [GroupMemberController::class, 'toggleAdmin']);
    Route::put('groups/{groupId}/members/{userId}/mute', [GroupMemberController::class, 'mute']);
    Route::post('groups/{groupId}/transfer', [GroupMemberController::class, 'transfer']);
    
    // Group Requests
    Route::get('groups/{groupId}/requests', [GroupRequestController::class, 'index']);
    Route::post('groups/{groupId}/requests', [GroupRequestController::class, 'store']);
    Route::post('groups/{groupId}/requests/{id}/approve', [GroupRequestController::class, 'approve']);
    Route::post('groups/{groupId}/requests/{id}/reject', [GroupRequestController::class, 'reject']);
    
    // Chat
    Route::get('conversations', [ChatController::class, 'index']);
    Route::get('conversations/{id}/messages', [ChatController::class, 'messages']);
    Route::post('conversations/{id}/messages', [ChatController::class, 'sendMessage']);
    Route::post('conversations/private/{friendId}', [ChatController::class, 'getPrivateConversation']);
});
