<?php

namespace Modules\SocialChat\Events;

use Modules\SocialChat\Models\Group;

class GroupCreated
{
    public function __construct(
        public Group $group
    ) {}
}
