<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Tests\Fixtures;

use Atendwa\Whitelist\WhitelistPlugin;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Override;

final class TestPanel extends PanelProvider
{
    #[Override]
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->middleware([StartSession::class, ShareErrorsFromSession::class])
            ->plugin(WhitelistPlugin::make())
            ->path('admin')
            ->id('admin')
            ->default();
    }
}
