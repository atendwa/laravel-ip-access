<?php

declare(strict_types=1);

namespace Atendwa\Whitelist;

use Atendwa\Whitelist\Filament\Resources\IpAddressWhitelistResource;
use Atendwa\Whitelist\Filament\Resources\TrustedDeviceResource;
use Atendwa\Whitelist\Support\DeviceCookie;
use BackedEnum;
use Closure;
use Filament\Clusters\Cluster;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Resources\Resource as FilamentResource;
use UnitEnum;

final class WhitelistPlugin implements Plugin
{
    private const string ID = 'whitelist';

    private const string EVERY_PAGE = '*';

    private static ?self $active = null;

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $placements = [];

    public static function make(): self
    {
        return new self;
    }

    public static function current(): ?self
    {
        return self::$active ?? self::on(Filament::getCurrentOrDefaultPanel());
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     *
     * @return TResult
     */
    public static function whileOn(?Panel $panel, Closure $callback): mixed
    {
        return self::activate(self::on($panel), $callback);
    }

    /**
     * @param  class-string<Cluster>  $cluster
     * @param  class-string<FilamentResource>|null  $for
     */
    public function cluster(string $cluster, ?string $for = null): self
    {
        return $this->place('cluster', $cluster, $for);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function navigationGroup(string|UnitEnum|Closure $group, ?string $for = null): self
    {
        return $this->place('group', $group, $for);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function navigationParentItem(string|Closure $item, ?string $for = null): self
    {
        return $this->place('parent_item', $item, $for);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function navigationSort(int|Closure $sort, ?string $for = null): self
    {
        return $this->place('sort', $sort, $for);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function registerNavigation(bool|Closure $condition = true, ?string $for = null): self
    {
        return $this->place('navigation', $condition, $for);
    }

    /**
     * @param  class-string<FilamentResource>  $for
     */
    public function navigationLabel(string|Closure $label, string $for = IpAddressWhitelistResource::class): self
    {
        return $this->place('label', $label, $for);
    }

    /**
     * @param  class-string<FilamentResource>  $for
     */
    public function navigationIcon(string|BackedEnum|Closure $icon, string $for = IpAddressWhitelistResource::class): self
    {
        return $this->place('icon', $icon, $for);
    }

    /**
     * @param  class-string<FilamentResource>  $for
     */
    public function activeNavigationIcon(string|BackedEnum|Closure $icon, string $for = IpAddressWhitelistResource::class): self
    {
        return $this->place('active_icon', $icon, $for);
    }

    /**
     * @param  class-string<FilamentResource>  $for
     */
    public function slug(string $slug, string $for = IpAddressWhitelistResource::class): self
    {
        return $this->place('slug', $slug, $for);
    }

    public function placement(string $resource, string $key): mixed
    {
        return value($this->placements[$resource][$key] ?? $this->placements[self::EVERY_PAGE][$key] ?? null);
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        self::activate($this, fn (): Panel => $panel->resources([
            IpAddressWhitelistResource::class,
            ...(DeviceCookie::isEnabled() ? [TrustedDeviceResource::class] : []),
        ]));
    }

    public function boot(Panel $panel): void {}

    private static function on(?Panel $panel): ?self
    {
        $plugin = $panel?->hasPlugin(self::ID) ? $panel->getPlugin(self::ID) : null;

        return $plugin instanceof self ? $plugin : null;
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     *
     * @return TResult
     */
    private static function activate(?self $plugin, Closure $callback): mixed
    {
        $previous = self::$active;
        self::$active = $plugin;

        try {
            return $callback();
        } finally {
            self::$active = $previous;
        }
    }

    private function place(string $key, mixed $value, ?string $for): self
    {
        $this->placements[$for ?? self::EVERY_PAGE][$key] = $value;

        return $this;
    }
}
