<?php

declare(strict_types=1);

namespace Atendwa\Whitelist;

use Atendwa\Whitelist\Enums\EntryAction;
use Atendwa\Whitelist\Exceptions\InvalidAddressPattern;
use Atendwa\Whitelist\Models\IpAddressWhitelist;
use Atendwa\Whitelist\Support\AddressPattern;
use Atendwa\Whitelist\Support\Decision;
use Atendwa\Whitelist\Support\DeviceCookie;
use Atendwa\Whitelist\Support\MacAddressResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final readonly class Whitelist
{
    public function __construct(private MacAddressResolver $macAddresses, private DeviceCookie $deviceCookie) {}

    /**
     * @param  array<array-key, string>  $only
     *
     * @throws InvalidAddressPattern
     */
    public function allows(Request $request, array $only = []): bool
    {
        if ($this->isOpen($request)) {
            return true;
        }

        $decision = $this->decide((string) $request->ip(), $this->userId($request), $only);

        if ($decision->isAllowed || $decision->isBlocked() || filled($only)) {
            return $decision->isAllowed;
        }

        return $this->deviceCookie->isTrusted($request);
    }

    /**
     * @param  array<array-key, string>  $only
     *
     * @throws InvalidAddressPattern
     */
    public function decide(string $ip, int|string|null $userId = null, array $only = []): Decision
    {
        $ip = AddressPattern::normaliseIp($ip);
        $entries = $this->entries($userId);
        $blockedBy = $this->firstMatch($this->patterns(EntryAction::Block, $entries), $ip);

        if (filled($blockedBy)) {
            return new Decision(isAllowed: false, pattern: $blockedBy);
        }

        $allowed = blank($only) ? $this->patterns(EntryAction::Allow, $entries) : collect($only);
        $allowedBy = $this->firstMatch($allowed, $ip);

        return new Decision(filled($allowedBy), $allowedBy);
    }

    private function isOpen(Request $request): bool
    {
        return ! config('whitelist.enabled')
            || $request->is(config()->array('whitelist.except'))
            || (DeviceCookie::isEnabled() && $request->is(DeviceCookie::PATH . '/*'));
    }

    private function userId(Request $request): int|string|null
    {
        $user = $request->user();
        $model = config('auth.providers.users.model');

        if (! is_string($model) || ! $user instanceof $model) {
            return null;
        }

        $id = $user->getAuthIdentifier();

        return is_int($id) || is_string($id) ? $id : null;
    }

    /**
     * @return Collection<int, IpAddressWhitelist>
     */
    private function entries(int|string|null $userId): Collection
    {
        if (! config('whitelist.database')) {
            return new Collection;
        }

        return IpAddressWhitelist::query()->active()->appliesTo($userId)->get()->toBase();
    }

    /**
     * @param  Collection<int, IpAddressWhitelist>  $entries
     *
     * @return Collection<array-key, mixed>
     */
    private function patterns(EntryAction $action, Collection $entries): Collection
    {
        $key = $action === EntryAction::Allow ? 'allow' : 'block';

        return collect(config()->array("whitelist.{$key}"))->merge($entries
            ->filter(fn (IpAddressWhitelist $entry): bool => $entry->action === $action)
            ->flatMap(fn (IpAddressWhitelist $entry): array => $entry->ip_addresses)
        );
    }

    /**
     * @param  Collection<array-key, mixed>  $patterns
     *
     * @throws InvalidAddressPattern
     */
    private function firstMatch(Collection $patterns, string $ip): ?string
    {
        return $patterns
            ->map(fn (mixed $value): AddressPattern => new AddressPattern(is_string($value) ? $value : ''))
            ->first(fn (AddressPattern $pattern): bool => $pattern->matches($ip, $this->macAddresses))
            ?->value;
    }
}
