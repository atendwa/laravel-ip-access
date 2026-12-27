<?php

declare(strict_types=1);

use Atendwa\IpAccess\Exceptions\InvalidAddressPattern;
use Atendwa\IpAccess\Support\AddressPattern;
use Atendwa\IpAccess\Support\MacAddressResolver;

function matchesAddress(string $pattern, string $ip): bool
{
    $devices = new MacAddressResolver(__DIR__ . '/../Fixtures/arp');

    return (new AddressPattern($pattern))->matches(AddressPattern::normaliseIp($ip), $devices);
}

it('matches an address the pattern covers', function (string $pattern, string $ip): void {
    expect(matchesAddress($pattern, $ip))->toBeTrue();
})->with([
    'exact address' => ['203.0.113.7', '203.0.113.7'],
    'exact IPv6 address, written differently' => ['2001:db8::1', '2001:0db8:0:0:0:0:0:1'],
    'subnet' => ['10.20.0.0/16', '10.20.255.255'],
    'every address' => ['0.0.0.0/0', '8.8.8.8'],
    'IPv6 subnet' => ['2001:db8::/32', '2001:db8:ffff::1'],
    'subnet of one address' => ['10.0.0.9/32', '10.0.0.9'],
    'IPv6 subnet of one address' => ['2001:db8::1/128', '2001:db8::1'],
    'range of one address' => ['10.0.0.9-10.0.0.9', '10.0.0.9'],
    'wildcard at the end' => ['10.0.*.*', '10.0.44.5'],
    'wildcard in the middle' => ['10.*.0.5', '10.99.0.5'],
    'first of a range' => ['10.0.0.9-10.0.0.20', '10.0.0.9'],
    'last of a range' => ['10.0.0.9 - 10.0.0.20', '10.0.0.20'],
    'IPv6 range' => ['2001:db8::1-2001:db8::ff', '2001:db8::a'],
    'private group' => ['private', '172.31.4.4'],
    'private group, IPv6' => ['Private', 'fd12::1'],
    'loopback group' => ['loopback', '::1'],
    'IPv4 address arriving as IPv6' => ['10.0.0.0/8', '::ffff:10.1.2.3'],
    'device' => ['aa:bb:cc:00:11:22', '192.168.1.20'],
    'device, written with dashes' => ['AA-BB-CC-00-11-22', '192.168.1.20'],
]);

it('does not match an address outside the pattern', function (string $pattern, string $ip): void {
    expect(matchesAddress($pattern, $ip))->toBeFalse();
})->with([
    'another address' => ['203.0.113.7', '203.0.113.70'],
    'outside the subnet' => ['10.20.0.0/16', '10.21.0.0'],
    'beside a subnet of one address' => ['10.0.0.9/32', '10.0.0.10'],
    'beside an IPv6 subnet of one address' => ['2001:db8::1/128', '2001:db8::2'],
    'IPv6 against every IPv4 address' => ['0.0.0.0/0', '2001:db8::1'],
    'outside the wildcard' => ['10.0.*.*', '10.1.0.0'],
    'wildcard does not swallow a dot' => ['10.0.0.*', '10.0.0.1.evil'],
    'before the range' => ['10.0.0.9-10.0.0.20', '10.0.0.8'],
    'after the range' => ['10.0.0.9-10.0.0.20', '10.0.0.21'],
    'after the range, but earlier in the alphabet' => ['10.0.0.9-10.0.0.20', '10.0.0.100'],
    'IPv6 against an IPv4 range' => ['10.0.0.9-10.0.0.20', '2001:db8::1'],
    'public address in the private group' => ['private', '8.8.8.8'],
    'public address arriving as IPv6 in the private group' => ['private', '::ffff:8.8.8.8'],
    'just outside 172.16.0.0/12' => ['private', '172.32.0.1'],
    'unknown device' => ['aa:bb:cc:00:11:22', '192.168.1.99'],
    'device that never answered' => ['00:00:00:00:00:00', '192.168.1.21'],
    'no address' => ['10.0.0.0/8', ''],
]);

it('refuses a pattern it cannot understand', function (string $pattern): void {
    expect(fn (): AddressPattern => new AddressPattern($pattern))->toThrow(InvalidAddressPattern::class);
})->with([
    'nothing' => [''],
    'word' => ['office'],
    'octet too high' => ['10.0.0.256'],
    'prefix too long' => ['10.0.0.0/33'],
    'IPv6 prefix too long' => ['2001:db8::/129'],
    'no prefix' => ['10.0.0.0/'],
    'netmask instead of a prefix' => ['10.0.0.0/255.0.0.0'],
    'short wildcard' => ['10.0.*'],
    'IPv6 wildcard' => ['2001:db8::*'],
    'lone wildcard' => ['*'],
    'backwards range' => ['10.0.0.20-10.0.0.9'],
    'range across versions' => ['10.0.0.1-2001:db8::1'],
    'unfinished range' => ['10.0.0.1-'],
    'IPv4 address written as IPv6' => ['::ffff:10.0.0.1'],
    'short MAC address' => ['aa:bb:cc:00:11'],
]);

it('finds no device when the system has no neighbour table', function (): void {
    expect((new MacAddressResolver('/does/not/exist'))->find('192.168.1.20'))->toBeNull();
});
