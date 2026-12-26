<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Facade;

use Atendwa\Whitelist\Support\Decision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;

/**
 * @method static bool allows(Request $request, array<array-key, string> $only = [])
 * @method static Decision decide(string $ip, int|string|null $userId = null, array<array-key, string> $only = [])
 *
 * @see \Atendwa\Whitelist\Whitelist
 */
class Whitelist extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Atendwa\Whitelist\Whitelist::class;
    }
}
