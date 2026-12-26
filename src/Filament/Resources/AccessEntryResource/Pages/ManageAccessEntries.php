<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Filament\Resources\AccessEntryResource\Pages;

use Atendwa\IpAccess\Filament\Resources\AccessEntryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Override;

final class ManageAccessEntries extends ManageRecords
{
    protected static string $resource = AccessEntryResource::class;

    #[Override]
    public function getSubheading(): string
    {
        return 'You are connected from ' . request()->ip();
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->slideOver(),
        ];
    }
}
