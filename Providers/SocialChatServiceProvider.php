<?php

namespace Modules\SocialChat\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\RealtimeMsg\Services\ConversationService;
use Modules\SocialChat\Handlers\SocialChatHandler;
use Modules\SocialChat\Services\FriendshipService;
use Modules\SocialChat\Services\GroupService;

class SocialChatServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/config.php',
            'socialchat'
        );

        // Bind services
        $this->app->singleton(FriendshipService::class);
        $this->app->singleton(GroupService::class);
        $this->app->singleton(SocialChatHandler::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        // Register handler with RealtimeMsg
        if ($this->app->bound(ConversationService::class)) {
            $conversationService = $this->app->make(ConversationService::class);
            $handler = $this->app->make(SocialChatHandler::class);
            $conversationService->registerHandler($handler);
        }

        // Publish config
        $this->publishes([
            __DIR__ . '/../../config/config.php' => config_path('socialchat.php'),
        ], 'socialchat-config');
    }
}
