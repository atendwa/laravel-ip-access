<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Filament\Resources\TrustedDeviceResource\Pages;

use Atendwa\Whitelist\Actions\CreateDeviceLink;
use Atendwa\Whitelist\Filament\Resources\TrustedDeviceResource;
use Atendwa\Whitelist\Models\TrustedDevice;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Override;

final class ManageTrustedDevices extends ManageRecords
{
    protected static string $resource = TrustedDeviceResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            Action::make('trust')
                ->schema([
                    TextInput::make('label')->label('Whose browser is it?')->placeholder('Ann, laptop')->maxLength(255)->required(),
                ])
                ->action(fn (array $data, CreateDeviceLink $createDeviceLink) => $this->showLink(
                    $createDeviceLink->execute(is_string($data['label']) ? $data['label'] : ''),
                ))
                ->authorize('create', TrustedDevice::class)
                ->modalSubmitActionLabel('Create link')
                ->label('Trust a device')
                ->slideOver(),
        ];
    }

    private function showLink(string $link): void
    {
        $minutes = config()->integer('whitelist.devices.link_minutes');

        Notification::make()
            ->title("Open this link in that browser within {$minutes} minutes. It works once.")
            ->body($link)
            ->persistent()
            ->success()
            ->send();
    }
}
