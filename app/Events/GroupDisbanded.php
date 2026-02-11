<?php

namespace Modules\SocialChat\Events;

use Modules\SocialChat\Models\Group;

class GroupDisbanded
{
    public function __construct(
        public Group $group
    ) {}
}
