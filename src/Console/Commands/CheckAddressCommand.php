<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Console\Commands;

use Atendwa\Whitelist\Exceptions\InvalidAddressPattern;
use Atendwa\Whitelist\Whitelist;
use Illuminate\Console\Command;

final class CheckAddressCommand extends Command
{
    protected $signature = 'whitelist:check
        {ip : The address to check}
        {--user= : The ID of the signed-in user}';

    protected $description = 'Say whether an address is allowed, and which entry decides it';

    /**
     * @throws InvalidAddressPattern
     */
    public function handle(Whitelist $whitelist): int
    {
        $ip = filter_var($this->argument('ip'), FILTER_VALIDATE_IP);
        $user = $this->option('user');

        if ($ip === false) {
            $this->components->error('That is not an IP address.');

            return self::INVALID;
        }

        if (! config('whitelist.enabled')) {
            $this->components->warn('The whitelist is off, so every address is allowed. With it on:');
        }

        $decision = $whitelist->decide($ip, is_string($user) ? $user : null);
        $this->components->twoColumnDetail($ip, $decision->reason());

        return $decision->isAllowed ? self::SUCCESS : self::FAILURE;
    }
}
