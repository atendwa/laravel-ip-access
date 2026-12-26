<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Console\Commands;

use Atendwa\IpAccess\Actions\CreateDeviceLink;
use Atendwa\IpAccess\Support\DeviceCookie;
use Illuminate\Console\Command;

final class TrustDeviceCommand extends Command
{
    protected $signature = 'ip-access:trust {label : Whose browser it is, such as "Ann, laptop"}';

    protected $description = 'Create a link that makes a browser trusted on every network';

    public function handle(CreateDeviceLink $createDeviceLink): int
    {
        $label = $this->argument('label');

        if (! DeviceCookie::isEnabled() || ! is_string($label)) {
            $this->components->error('Trusted devices are off. Set IP_ACCESS_DEVICES=true first.');

            return self::FAILURE;
        }

        $minutes = config()->integer('ip-access.devices.link_minutes');
        $this->components->info("Open this link in that browser within {$minutes} minutes. It works once.");
        $this->line($createDeviceLink->execute($label));

        return self::SUCCESS;
    }
}
