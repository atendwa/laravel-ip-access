<?php

declare(strict_types=1);

namespace Atendwa\IpAccess;

use Atendwa\IpAccess\Enums\EntryAction;
use Atendwa\IpAccess\Exceptions\InvalidAddressPattern;
use Atendwa\IpAccess\Models\AccessEntry;
use Atendwa\IpAccess\Support\AddressPattern;
use Atendwa\IpAccess\Support\Decision;
use Atendwa\IpAccess\Support\DeviceCookie;
use Atendwa\IpAccess\Support\MacAddressResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final readonly class IpAccess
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
        return ! config('ip-access.enabled')
            || $request->is(config()->array('ip-access.except'))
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
     * @return Collection<int, AccessEntry>
     */
    private function entries(int|string|null $userId): Collection
    {
        if (! config('ip-access.database')) {
            return new Collection;
        }

        return AccessEntry::query()->active()->appliesTo($userId)->get()->toBase();
    }

    /**
     * @param  Collection<int, AccessEntry>  $entries
     *
     * @return Collection<array-key, mixed>
     */
    private function patterns(EntryAction $action, Collection $entries): Collection
    {
        return collect(config()->array("ip-access.{$action->value}"))->merge($entries
            ->filter(fn (AccessEntry $entry): bool => $entry->action === $action)
            ->flatMap(fn (AccessEntry $entry): array => $entry->ip_addresses)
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
