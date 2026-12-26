<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Support;

use Atendwa\IpAccess\Models\TrustedDevice;
use Illuminate\Http\Request;

final readonly class DeviceCookie
{
    public const string NAME = 'ip_access_device';

    public const string PATH = 'ip-access/trust';

    public static function isEnabled(): bool
    {
        return config('ip-access.devices.enabled') && config('ip-access.database');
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
