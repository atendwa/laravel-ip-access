<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Console\Commands;

use Atendwa\IpAccess\Exceptions\InvalidAddressPattern;
use Atendwa\IpAccess\IpAccess;
use Illuminate\Console\Command;

final class CheckAddressCommand extends Command
{
    protected $signature = 'ip-access:check
        {ip : The address to check}
        {--user= : The ID of the signed-in user}';

    protected $description = 'Say whether an address is allowed, and which entry decides it';

    /**
     * @throws InvalidAddressPattern
     */
    public function handle(IpAccess $ipAccess): int
    {
        $ip = filter_var($this->argument('ip'), FILTER_VALIDATE_IP);
        $user = $this->option('user');

        if ($ip === false) {
            $this->components->error('That is not an IP address.');

            return self::INVALID;
        }

        if (! config('ip-access.enabled')) {
            $this->components->warn('The check is off, so every address is allowed. With it on:');
        }

        $decision = $ipAccess->decide($ip, is_string($user) ? $user : null);
        $this->components->twoColumnDetail($ip, $decision->reason());

        return $decision->isAllowed ? self::SUCCESS : self::FAILURE;
    }
}
