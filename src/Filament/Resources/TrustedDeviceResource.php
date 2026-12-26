<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Filament\Resources;

use Atendwa\Whitelist\Filament\Concerns\HasWhitelistNavigation;
use Atendwa\Whitelist\Filament\Resources\TrustedDeviceResource\Pages\ManageTrustedDevices;
use Atendwa\Whitelist\Models\TrustedDevice;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Override;

final class TrustedDeviceResource extends Resource
{
    use HasWhitelistNavigation;

    protected static ?string $model = TrustedDevice::class;

    protected static ?string $slug = 'trusted-devices';

    protected static bool $isScopedToTenant = false;

    protected static string $defaultNavigationLabel = 'Trusted devices';

    protected static ?string $recordTitleAttribute = 'label';

    #[Override]
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label('Device')->searchable()->sortable(),
                TextColumn::make('status')
                    ->state(fn (TrustedDevice $record): string => $record->status())
                    ->color(fn (string $state): string => $state === 'Trusted' ? 'success' : 'gray')
                    ->badge(),
                TextColumn::make('last_used_at')->label('Last used')->placeholder('Never')->since()->sortable(),
                TextColumn::make('expires_at')->label('Until')->placeholder('Not trusted yet')->date()->sortable(),
            ])
            ->recordActions([
                DeleteAction::make()->label('Stop trusting'),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ManageTrustedDevices::route('/'),
        ];
    }

    protected static function configKey(): string
    {
        return 'device_resource';
    }
}
