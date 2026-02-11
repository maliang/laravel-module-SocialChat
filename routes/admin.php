<?php

use Illuminate\Support\Facades\Route;
use Modules\SocialChat\Http\Controllers\Admin\FriendshipController;
use Modules\SocialChat\Http\Controllers\Admin\GroupController;

Route::prefix('api/admin/social')->middleware(['auth:admin'])->group(function () {
    // Groups
    Route::resource('groups', GroupController::class)->except(['create', 'edit']);
    Route::post('groups/{id}/disband', [GroupController::class, 'disband']);
    Route::get('groups/{id}/members', [GroupController::class, 'viewMembers']);
    
    // Friendships (read-only)
    Route::get('friendships', [FriendshipController::class, 'index']);
    Route::get('friendships/{id}', [FriendshipController::class, 'show']);
});
