<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Actions;

use Atendwa\IpAccess\Models\TrustedDevice;
use Illuminate\Support\Str;

final readonly class CreateDeviceLink
{
    public function execute(string $label): string
    {
        $link = Str::random(64);

        TrustedDevice::query()->create([
            'link_expires_at' => now()->addMinutes(config()->integer('ip-access.devices.link_minutes')),
            'link_hash' => TrustedDevice::hash($link),
            'label' => $label,
        ]);

        return route('ip-access.trust', $link);
    }
}
