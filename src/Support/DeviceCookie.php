<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Support;

use Atendwa\Whitelist\Models\TrustedDevice;
use Illuminate\Http\Request;

final readonly class DeviceCookie
{
    public const string NAME = 'whitelist_device';

    public const string PATH = 'whitelist/trust';

    public static function isEnabled(): bool
    {
        return config('whitelist.devices.enabled') && config('whitelist.database');
    }

    public function isTrusted(Request $request): bool
    {
        $token = $request->cookie(self::NAME);

        if (! self::isEnabled() || ! is_string($token)) {
            return false;
        }

        $device = TrustedDevice::query()->withToken($token)->first();
        $device?->recordUse();

        return filled($device);
    }
}
