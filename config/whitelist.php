<?php

declare(strict_types=1);

use Illuminate\Support\Str;

$addresses = static fn (mixed $list): array => array_values(
    array_filter(array_map(Str::trim(...), explode(',', is_string($list) ? $list : '')))
);

return [
    'enabled' => env('WHITELIST_ENABLED', true),

    'database' => env('WHITELIST_DATABASE', true),

    'allow' => $addresses(env('WHITELIST_ALLOW')),

    'block' => $addresses(env('WHITELIST_BLOCK')),

    'devices' => [
        'enabled' => env('WHITELIST_DEVICES', false),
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
        'cluster' => null,
        'group' => null,
        'sort' => 0,
        'icon' => 'heroicon-o-globe-europe-africa',
    ],
];
