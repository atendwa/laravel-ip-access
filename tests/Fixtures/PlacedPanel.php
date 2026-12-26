<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Tests\Fixtures;

use Atendwa\IpAccess\Filament\Resources\TrustedDeviceResource;
use Atendwa\IpAccess\IpAccessPlugin;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Override;

final class PlacedPanel extends PanelProvider
{
    #[Override]
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->middleware([StartSession::class, ShareErrorsFromSession::class])
            ->pages([OfficeCluster::class])
            ->path('placed')
            ->id('placed')
            ->plugin(IpAccessPlugin::make()
                ->navigationLabel('Browsers', for: TrustedDeviceResource::class)
                ->navigationSort(9, for: TrustedDeviceResource::class)
                ->activeNavigationIcon('heroicon-s-lock-closed')
                ->navigationIcon('heroicon-o-lock-closed')
                ->navigationLabel(fn (): string => 'Access')
                ->cluster(OfficeCluster::class)
                ->navigationGroup('Security')
                ->navigationSort(5)
                ->slug('access'));
    }
}
