# SocialChat 模块 - Claude 开发指令

## 工作流偏好

```bash
cat Modules/SocialChat/module.json
cat Modules/SocialChat/AGENTS.md
cat Modules/SocialChat/app/Models/Message.php
```

## 特定约束

### 1. 好友关系双向性

```php
// ✅ 正确：创建双向好友关系
DB::transaction(function () use ($userId, $friendId) {
    Friend::create(['user_id' => $userId, 'friend_id' => $friendId]);
    Friend::create(['user_id' => $friendId, 'friend_id' => $userId]);
});

// ❌ 错误：只创建单向关系
Friend::create(['user_id' => $userId, 'friend_id' => $friendId]);
```

### 2. 消息实时推送

```php
// ✅ 正确：发送消息后推送
$message = Message::create([...]);
event(new MessageSent($message));

// 更新会话未读数
$conversation->increment('unread_count');
```

### 3. 群组权限验证

```php
// ✅ 正确：验证群组权限
$member = GroupMember::where('group_id', $groupId)
    ->where('user_id', auth()->id())
    ->first();

if (!$member || !in_array($member->role, ['owner', 'admin'])) {
    abort(403, '无权操作');
}
```

## 常用命令

```bash
php artisan socialchat:install
php artisan migrate --path=Modules/SocialChat/database/migrations

# 调试
php artisan tinker
>>> $user = \App\Models\User::first();
>>> $user->friends;
>>> $user->groups;
```

## 故障排查

1. **消息不推送** - 检查 WebSocket 连接和事件监听
2. **未读数不准确** - 检查会话更新逻辑
3. **好友关系异常** - 检查双向关系创建
4. **群组权限错误** - 检查成员角色验证
