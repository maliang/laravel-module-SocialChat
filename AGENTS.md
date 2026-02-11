# SocialChat 模块 - AI 代理开发指南

## 模块概述

**模块名称**: SocialChat  
**模块类型**: Business（业务模块）  
**优先级**: 0  
**描述**: QQ-like 即时通讯系统，支持好友和群组聊天

## 数据模型

### Friend（好友）
**表名**: `social_friends`
- `user_id`: 用户 ID
- `friend_id`: 好友 ID
- `remark`: 备注名称
- `group_id`: 好友分组 ID
- `status`: 状态（pending/accepted/blocked）

### Group（群组）
**表名**: `social_groups`
- `name`: 群组名称
- `avatar`: 群头像
- `owner_id`: 群主 ID
- `member_count`: 成员数
- `announcement`: 群公告

### GroupMember（群成员）
**表名**: `social_group_members`
- `group_id`: 群组 ID
- `user_id`: 用户 ID
- `role`: 角色（owner/admin/member）
- `nickname`: 群昵称

### Message（消息）
**表名**: `social_messages`
- `sender_id`: 发送者 ID
- `receiver_id`: 接收者 ID（私聊）
- `group_id`: 群组 ID（群聊）
- `content`: 消息内容
- `type`: 消息类型（text/image/voice/video）
- `is_read`: 是否已读

### Conversation（会话）
**表名**: `social_conversations`
- `user_id`: 用户 ID
- `target_id`: 目标 ID（好友或群组）
- `type`: 会话类型（private/group）
- `last_message`: 最后消息
- `unread_count`: 未读数

## 开发规范

### 1. 好友关系验证

```php
// 检查是否是好友
public function isFriend(int $userId, int $friendId): bool
{
    return Friend::where('user_id', $userId)
        ->where('friend_id', $friendId)
        ->where('status', 'accepted')
        ->exists();
}
```

### 2. 消息发送

```php
// 发送私聊消息
public function sendPrivateMessage(int $receiverId, string $content): Message
{
    $message = Message::create([
        'sender_id' => auth()->id(),
        'receiver_id' => $receiverId,
        'content' => $content,
        'type' => 'text',
    ]);
    
    // 推送消息
    event(new MessageSent($message));
    
    // 更新会话
    $this->updateConversation($receiverId, $message);
    
    return $message;
}
```

### 3. 未读数管理

```php
// 标记消息已读
public function markAsRead(int $conversationId): void
{
    Conversation::where('id', $conversationId)
        ->update(['unread_count' => 0]);
    
    Message::where('conversation_id', $conversationId)
        ->where('receiver_id', auth()->id())
        ->where('is_read', false)
        ->update(['is_read' => true]);
}
```

## 依赖关系

- **RealtimeMsg 模块**：实时消息推送
- **Member 模块**：用户管理
