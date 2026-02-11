<?php

namespace Modules\SocialChat\Events;

use Modules\SocialChat\Models\Group;
use Modules\SocialChat\Models\GroupMember;

class GroupMemberLeft
{
    public function __construct(
        public Group $group,
        public GroupMember $member
    ) {}
}
