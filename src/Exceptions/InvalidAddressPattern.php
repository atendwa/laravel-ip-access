<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Exceptions;

use InvalidArgumentException;

final class InvalidAddressPattern extends InvalidArgumentException
{
    public static function for(string $value): self
    {
        return new self("\"{$value}\" is not an IP address, subnet, range, wildcard, MAC address or group.");
    }
}
