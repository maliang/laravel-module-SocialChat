<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Friend Settings
    |--------------------------------------------------------------------------
    */
    'friend' => [
        'max_friends' => env('SOCIALCHAT_MAX_FRIENDS', 5000),
        'max_groups' => env('SOCIALCHAT_MAX_FRIEND_GROUPS', 50),
        'request_expire_days' => env('SOCIALCHAT_REQUEST_EXPIRE_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Group Settings
    |--------------------------------------------------------------------------
    */
    'group' => [
        'max_groups_per_user' => env('SOCIALCHAT_MAX_GROUPS_PER_USER', 500),
        'max_owned_groups' => env('SOCIALCHAT_MAX_OWNED_GROUPS', 100),
        'default_max_members' => env('SOCIALCHAT_DEFAULT_MAX_MEMBERS', 200),
        'max_admins' => env('SOCIALCHAT_MAX_ADMINS', 10),
        'name_min_length' => 2,
        'name_max_length' => 64,
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Settings
    |--------------------------------------------------------------------------
    */
    'notification' => [
        'friend_request' => true,
        'friend_accepted' => true,
        'group_invite' => true,
        'group_request' => true,
        'group_approved' => true,
    ],
];
