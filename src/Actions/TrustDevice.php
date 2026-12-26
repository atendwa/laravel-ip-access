<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Actions;

use Atendwa\Whitelist\Models\TrustedDevice;
use Illuminate\Support\Str;

final readonly class TrustDevice
{
    public function execute(string $link): ?string
    {
        $token = Str::random(64);

        $trusted = TrustedDevice::query()->withLink($link)->update([
            'expires_at' => now()->addDays(config()->integer('whitelist.devices.days')),
            'token_hash' => TrustedDevice::hash($token),
            'link_expires_at' => null,
            'link_hash' => null,
        ]);

        return $trusted === 1 ? $token : null;
    }
}
