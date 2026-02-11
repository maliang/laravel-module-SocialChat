<?php

namespace Modules\SocialChat\Events;

use Modules\SocialChat\Models\Group;
use Modules\SocialChat\Models\GroupMember;

class GroupMemberJoined
{
    public function __construct(
        public Group $group,
        public GroupMember $member
    ) {}
}
