<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Console\Commands;

use Atendwa\IpAccess\Console\Concerns\RemovesRecords;
use Atendwa\IpAccess\Models\TrustedDevice;
use Illuminate\Console\Command;

final class UntrustDeviceCommand extends Command
{
    use RemovesRecords;

    protected $signature = 'ip-access:untrust {id? : The ID of the device; leave it out to choose from a list}';

    protected $description = 'Stop trusting a device';

    public function handle(): int
    {
        $devices = TrustedDevice::query()->get()
            ->mapWithKeys(fn (TrustedDevice $device): array => [$device->id => "{$device->label} ({$device->status()})"]);

        return $this->removeOne(TrustedDevice::query(), $devices->all());
    }
}
