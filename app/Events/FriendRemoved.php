<?php

namespace Modules\SocialChat\Events;

class FriendRemoved
{
    public function __construct(
        public int $userId,
        public int $friendId
    ) {}
}
