<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Http\Controllers;

use Atendwa\IpAccess\Actions\TrustDevice;
use Atendwa\IpAccess\Models\TrustedDevice;
use Atendwa\IpAccess\Support\DeviceCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

final readonly class TrustDeviceController
{
    public function show(string $link): Response
    {
        $device = TrustedDevice::query()->withLink($link)->firstOrFail();

        return response()
            ->view('ip-access::trust', ['label' => $device->label])
            ->withHeaders(['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store']);
    }

    /**
     * @throws HttpException
     */
    public function store(string $link, TrustDevice $trustDevice): RedirectResponse
    {
        $token = $trustDevice->execute($link);

        abort_if(blank($token), 404);

        $minutes = config()->integer('ip-access.devices.days') * 24 * 60;

        return redirect('/')->withCookie(cookie(DeviceCookie::NAME, $token, $minutes, httpOnly: true, sameSite: 'lax'));
    }
}
