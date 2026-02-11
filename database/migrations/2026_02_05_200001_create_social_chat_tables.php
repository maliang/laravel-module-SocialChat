<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 好友关系表 (双向存储，A-B 和 B-A 各一条)
        Schema::create('sc_friendships', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');           // 用户ID
            $table->unsignedBigInteger('friend_id');         // 好友ID
            $table->string('remark', 64)->nullable();        // 好友备注
            $table->string('group_name', 32)->nullable();    // 分组名称
            $table->unsignedBigInteger('conversation_id')->nullable(); // 关联会话
            $table->boolean('is_blocked')->default(false);   // 是否拉黑
            $table->boolean('is_muted')->default(false);     // 是否免打扰
            $table->boolean('is_pinned')->default(false);    // 是否置顶
            $table->timestamps();
            
            $table->unique(['user_id', 'friend_id']);
            $table->index('friend_id');
            $table->index('group_name');
        });

        // 好友申请表
        Schema::create('sc_friend_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('from_user_id');      // 申请人
            $table->unsignedBigInteger('to_user_id');        // 被申请人
            $table->string('message', 255)->nullable();      // 申请留言
            $table->string('status', 16)->default('pending'); // pending, accepted, rejected, expired
            $table->timestamp('handled_at')->nullable();     // 处理时间
            $table->timestamps();
            
            $table->index(['to_user_id', 'status']);
            $table->index(['from_user_id', 'status']);
        });

        // 群组表
        Schema::create('sc_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64);                      // 群名称
            $table->string('avatar', 255)->nullable();       // 群头像
            $table->text('description')->nullable();         // 群描述
            $table->unsignedBigInteger('owner_id');          // 群主ID
            $table->unsignedBigInteger('conversation_id')->nullable(); // 关联会话
            $table->unsignedInteger('member_count')->default(0);
            $table->unsignedInteger('max_members')->default(200);
            $table->string('join_mode', 16)->default('approval'); // open, approval, invite_only
            $table->boolean('is_muted')->default(false);     // 全员禁言
            $table->string('status', 16)->default('active'); // active, disbanded
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('owner_id');
            $table->index('status');
        });

        // 群成员表
        Schema::create('sc_group_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('group_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 16)->default('member');   // owner, admin, member
            $table->string('nickname', 64)->nullable();      // 群内昵称
            $table->boolean('is_muted')->default(false);     // 是否被禁言
            $table->timestamp('muted_until')->nullable();    // 禁言截止时间
            $table->boolean('is_blocked')->default(false);   // 是否被踢出（软删除）
            $table->unsignedBigInteger('invited_by')->nullable();
            $table->timestamp('joined_at');
            $table->timestamps();
            
            $table->unique(['group_id', 'user_id']);
            $table->index('user_id');
            $table->index('role');
            
            $table->foreign('group_id')->references('id')->on('sc_groups')->onDelete('cascade');
        });

        // 群申请表
        Schema::create('sc_group_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('group_id');
            $table->unsignedBigInteger('user_id');
            $table->string('message', 255)->nullable();
            $table->string('status', 16)->default('pending'); // pending, approved, rejected
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            
            $table->index(['group_id', 'status']);
            $table->index(['user_id', 'status']);
            
            $table->foreign('group_id')->references('id')->on('sc_groups')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sc_group_requests');
        Schema::dropIfExists('sc_group_members');
        Schema::dropIfExists('sc_groups');
        Schema::dropIfExists('sc_friend_requests');
        Schema::dropIfExists('sc_friendships');
    }
};
