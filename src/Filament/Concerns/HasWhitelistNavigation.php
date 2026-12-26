<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Filament\Concerns;

use Filament\Clusters\Cluster;

trait HasWhitelistNavigation
{
    public static function getCluster(): ?string
    {
        $cluster = config('whitelist.resource.cluster');

        return is_string($cluster) && is_subclass_of($cluster, Cluster::class) ? $cluster : null;
    }

    public static function getNavigationGroup(): ?string
    {
        $group = config('whitelist.resource.group');

        return is_string($group) ? $group : null;
    }

    public static function getNavigationSort(): int
    {
        return config()->integer('whitelist.resource.sort');
    }
}
