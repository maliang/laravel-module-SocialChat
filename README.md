# SocialChat 社交聊天模块

## 模块简介

SocialChat 模块提供类似 QQ 的即时通讯系统，支持好友管理、群组聊天、消息推送等功能。

### 核心功能

- **好友管理**：添加好友、好友列表、好友分组
- **私聊功能**：一对一聊天、消息记录
- **群组功能**：创建群组、群聊、群管理
- **消息推送**：实时消息推送
- **消息类型**：文本、图片、语音、视频

## 安装

```bash
php artisan module:enable SocialChat
php artisan socialchat:install
```

## 核心模型

### Friend（好友）
- 好友关系
- 好友备注
- 好友分组

### Group（群组）
- 群组信息
- 群成员
- 群公告

### Message（消息）
- 消息内容
- 发送者、接收者
- 消息类型

### Conversation（会话）
- 会话类型（私聊/群聊）
- 最后消息
- 未读数

## 使用示例

```php
use Modules\SocialChat\Models\Friend;
use Modules\SocialChat\Models\Message;

// 添加好友
$friend = Friend::create([
    'user_id' => 1,
    'friend_id' => 2,
    'remark' => '张三',
    'status' => 'accepted',
]);

// 发送消息
$message = Message::create([
    'sender_id' => 1,
    'receiver_id' => 2,
    'content' => 'Hello',
    'type' => 'text',
]);
```

## 依赖关系

- **RealtimeMsg 模块**：实时消息推送
- **Member 模块**：用户管理
