<?php

namespace Modules\SocialChat\Events;

use Modules\SocialChat\Models\FriendRequest;

class FriendRequestSent
{
    public function __construct(
        public FriendRequest $request
    ) {}
}
