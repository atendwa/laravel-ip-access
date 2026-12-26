<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Support;

use Atendwa\Whitelist\Exceptions\InvalidAddressPattern;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;

final readonly class AddressPattern
{
    public const array GROUPS = [
        'private' => ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', 'fc00::/7'],
        'loopback' => ['127.0.0.0/8', '::1/128'],
    ];

    private const string MAC = '/^[0-9a-f]{2}(:[0-9a-f]{2}){5}$/';

    public string $value;

    /**
     * @throws InvalidAddressPattern
     */
    public function __construct(string $value)
    {
        $this->value = $this->normalise($value);

        if (! $this->isValid()) {
            throw InvalidAddressPattern::for($value);
        }
    }

    public static function normaliseIp(string $ip): string
    {
        $packed = filter_var($ip, FILTER_VALIDATE_IP) ? inet_pton($ip) : false;

        if ($packed === false) {
            return $ip;
        }

        return (string) inet_ntop(self::isMapped($packed) ? mb_substr($packed, 12, null, '8bit') : $packed);
    }

    public function isMac(): bool
    {
        return preg_match(self::MAC, $this->value) === 1;
    }

    public function matches(string $ip, MacAddressResolver $devices): bool
    {
        if (! self::isIp($ip)) {
            return false;
        }

        return match (true) {
            $this->isMac() => $devices->find($ip) === $this->value,
            $this->isWildcard() => Str::is($this->value, $ip),
            $this->isRange() => $this->isWithinRange($ip),
            default => IpUtils::checkIp($ip, self::GROUPS[$this->value] ?? $this->value),
        };
    }

    private static function isMapped(string $packed): bool
    {
        return str_starts_with($packed, str_repeat("\0", 10) . "\xff\xff") && mb_strlen($packed, '8bit') === 16;
    }

    private static function isIp(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_IP) !== false && ! self::isMapped((string) inet_pton($value));
    }

    private function normalise(string $value): string
    {
        $value = mb_strtolower(Str::trim($value));
        $colons = str_replace('-', ':', $value);

        return preg_match(self::MAC, $colons) === 1 ? $colons : $value;
    }

    private function isValid(): bool
    {
        return match (true) {
            array_key_exists($this->value, self::GROUPS), $this->isMac() => true,
            $this->isWildcard() => $this->isValidWildcard(),
            $this->isRange() => $this->isValidRange(),
            str_contains($this->value, '/') => $this->isValidSubnet(),
            default => self::isIp($this->value),
        };
    }

    private function isWildcard(): bool
    {
        return str_contains($this->value, '*');
    }

    private function isRange(): bool
    {
        return str_contains($this->value, '-');
    }

    private function isValidWildcard(): bool
    {
        $octets = explode('.', $this->value);
        $example = array_map(fn (string $octet): string => $octet === '*' ? '0' : $octet, $octets);

        return filter_var(implode('.', $example), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
    }

    private function isValidRange(): bool
    {
        [$from, $to] = $this->limits();

        if (! self::isIp($from) || ! self::isIp($to)) {
            return false;
        }

        [$first, $last] = [(string) inet_pton($from), (string) inet_pton($to)];

        return mb_strlen($first, '8bit') === mb_strlen($last, '8bit') && strcmp($first, $last) <= 0;
    }

    private function isValidSubnet(): bool
    {
        [$ip, $bits] = explode('/', $this->value, 2);

        return self::isIp($ip) && ctype_digit($bits) && (int) $bits <= (str_contains($ip, ':') ? 128 : 32);
    }

    private function isWithinRange(string $ip): bool
    {
        $packed = (string) inet_pton($ip);
        [$first, $last] = array_map(fn (string $limit): string => (string) inet_pton($limit), $this->limits());

        return mb_strlen($packed, '8bit') === mb_strlen($first, '8bit')
            && strcmp($packed, $first) >= 0
            && strcmp($packed, $last) <= 0;
    }

    /**
     * @return array{string, string}
     */
    private function limits(): array
    {
        [$from, $to] = explode('-', $this->value, 2);

        return [Str::trim($from), Str::trim($to)];
    }
}
