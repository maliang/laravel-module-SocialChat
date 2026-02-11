<?php

namespace Modules\SocialChat\Events;

use Modules\SocialChat\Models\FriendRequest;
use Modules\SocialChat\Models\Friendship;

class FriendRequestAccepted
{
    public function __construct(
        public FriendRequest $request,
        public Friendship $friendship
    ) {}
}
