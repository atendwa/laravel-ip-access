<?php

declare(strict_types=1);

use Illuminate\Support\Str;

$addresses = static fn (mixed $list): array => array_values(
    array_filter(array_map(Str::trim(...), explode(',', is_string($list) ? $list : '')))
);

return [
    'enabled' => env('IP_ACCESS_ENABLED', true),

    'database' => env('IP_ACCESS_DATABASE', true),

    'allow' => $addresses(env('IP_ACCESS_ALLOW')),

    'block' => $addresses(env('IP_ACCESS_BLOCK')),

    'devices' => [
        'enabled' => env('IP_ACCESS_DEVICES', false),
        'link_minutes' => 15,
        'days' => 365,
    ],

    'except' => [],

    'status' => 403,

    'message' => 'Your address is not allowed to access this application.',

    'user' => [
        'title_attribute' => 'name',
    ],

    'resource' => [
        'navigation' => true,
        'cluster' => null,
        'group' => null,
        'parent_item' => null,
        'sort' => null,
        'label' => null,
        'icon' => 'heroicon-o-globe-europe-africa',
        'active_icon' => null,
        'slug' => null,
    ],

    'device_resource' => [
        'navigation' => null,
        'cluster' => null,
        'group' => null,
        'parent_item' => null,
        'sort' => null,
        'label' => null,
        'icon' => 'heroicon-o-device-phone-mobile',
        'active_icon' => null,
        'slug' => null,
    ],
];
