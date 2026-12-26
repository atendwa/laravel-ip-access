<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Filament\Concerns;

use Atendwa\IpAccess\IpAccessPlugin;
use BackedEnum;
use Closure;
use Filament\Clusters\Cluster;
use Filament\Panel;
use Filament\Resources\ResourceConfiguration;
use UnitEnum;

trait HasIpAccessNavigation
{
    public static function getCluster(): ?string
    {
        $cluster = self::placement('cluster') ?? config('ip-access.resource.cluster');

        return is_string($cluster) && is_subclass_of($cluster, Cluster::class) ? $cluster : null;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        $group = self::placement('group') ?? config('ip-access.resource.group');

        return is_string($group) || $group instanceof UnitEnum ? $group : null;
    }

    public static function getNavigationParentItem(): ?string
    {
        $item = self::placement('parent_item') ?? config('ip-access.resource.parent_item');

        return is_string($item) ? $item : null;
    }

    public static function getNavigationSort(): ?int
    {
        $sort = self::placement('sort') ?? config('ip-access.resource.sort');

        return is_int($sort) ? $sort : null;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) (self::placement('navigation') ?? config('ip-access.resource.navigation') ?? true);
    }

    public static function getNavigationLabel(): string
    {
        $label = self::placement('label');

        return is_string($label) ? $label : self::$defaultNavigationLabel;
    }

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        $icon = self::placement('icon');

        return is_string($icon) || $icon instanceof BackedEnum ? $icon : null;
    }

    public static function getActiveNavigationIcon(): string|BackedEnum|null
    {
        $icon = self::placement('active_icon');

        return is_string($icon) || $icon instanceof BackedEnum ? $icon : self::getNavigationIcon();
    }

    public static function getSlug(?Panel $panel = null): string
    {
        $slug = $panel instanceof Panel
            ? IpAccessPlugin::whileOn($panel, fn (): mixed => self::placement('slug'))
            : self::placement('slug');

        return is_string($slug) ? $slug : parent::getSlug($panel);
    }

    public static function getRouteBaseName(?Panel $panel = null): string
    {
        return $panel instanceof Panel
            ? IpAccessPlugin::whileOn($panel, fn (): string => parent::getRouteBaseName($panel))
            : parent::getRouteBaseName();
    }

    public static function registerRoutes(
        Panel $panel,
        ?Closure $registerPageRoutes = null,
        ?ResourceConfiguration $configuration = null,
    ): void {
        IpAccessPlugin::whileOn($panel, function () use ($panel, $registerPageRoutes, $configuration): void {
            parent::registerRoutes($panel, $registerPageRoutes, $configuration);
        });
    }

    abstract protected static function configKey(): string;

    private static function placement(string $key): mixed
    {
        return IpAccessPlugin::current()?->placement(self::class, $key) ?? config('ip-access.' . self::configKey() . ".{$key}");
    }
}
