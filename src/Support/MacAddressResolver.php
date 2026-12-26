<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Support;

final readonly class MacAddressResolver
{
    private const int COMPLETE = 0x2;

    public function __construct(private string $table = '/proc/net/arp') {}

    public function find(string $ip): ?string
    {
        $table = is_readable($this->table) ? (string) file_get_contents($this->table) : '';
        $row = '/^' . preg_quote($ip, '/') . '\s+\S+\s+(?<flags>0x\d+)\s+(?<mac>[0-9a-f:]{17})\s/mi';

        if (preg_match($row, $table, $match) !== 1 || (intval($match['flags'], 16) & self::COMPLETE) === 0) {
            return null;
        }

        return mb_strtolower($match['mac']);
    }
}
