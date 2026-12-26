<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Filament\Resources;

use Atendwa\Whitelist\Enums\EntryAction;
use Atendwa\Whitelist\Filament\Resources\IpAddressWhitelistResource\Pages\ManageIpAddressWhitelists;
use Atendwa\Whitelist\Models\IpAddressWhitelist;
use Atendwa\Whitelist\Rules\ValidAddressPattern;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Clusters\Cluster;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Override;

final class IpAddressWhitelistResource extends Resource
{
    protected static ?string $model = IpAddressWhitelist::class;

    protected static ?string $modelLabel = 'whitelist entry';

    protected static ?string $pluralModelLabel = 'whitelist entries';

    protected static ?string $navigationLabel = 'Whitelist';

    protected static ?string $slug = 'whitelist';

    protected static bool $isScopedToTenant = false;

    #[Override]
    public static function getCluster(): ?string
    {
        $cluster = config('whitelist.resource.cluster');

        return is_string($cluster) && is_subclass_of($cluster, Cluster::class) ? $cluster : null;
    }

    #[Override]
    public static function getNavigationGroup(): ?string
    {
        $group = config('whitelist.resource.group');

        return is_string($group) ? $group : null;
    }

    #[Override]
    public static function getNavigationSort(): int
    {
        return config()->integer('whitelist.resource.sort');
    }

    #[Override]
    public static function getNavigationIcon(): string
    {
        return config()->string('whitelist.resource.icon');
    }

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('label')->maxLength(255)->placeholder('Head office'),

            ToggleButtons::make('action')
                ->options(self::actionValues(fn (EntryAction $action): string => $action->label()))
                ->colors(self::actionValues(fn (EntryAction $action): string => $action->color()))
                ->icons(self::actionValues(fn (EntryAction $action): string => $action->icon()))
                ->helperText('A blocked address stays blocked, whatever else allows it.')
                ->default(EntryAction::Allow->value)
                ->required()
                ->inline(),

            TagsInput::make('ip_addresses')
                ->helperText('Such as 10.0.0.7, 10.0.0.0/8, 10.0.*.*, 10.0.0.1-10.0.0.50 or private.')
                ->nestedRecursiveRules([new ValidAddressPattern])
                ->label('Addresses')
                ->required(),

            Select::make('user_id')
                ->relationship('user', self::userTitle())
                ->placeholder('Everyone')
                ->label('Only for')
                ->searchable(),

            DateTimePicker::make('expires_at')->label('Until')->helperText('Leave empty to keep it.'),
        ]);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->placeholder('No label')->searchable()->sortable(),
                TextColumn::make('ip_addresses')->label('Addresses')->badge()->color('gray'),
                TextColumn::make('action')
                    ->formatStateUsing(fn (EntryAction $state): string => $state->label())
                    ->color(fn (EntryAction $state): string => $state->color())
                    ->badge(),
                TextColumn::make('user.' . self::userTitle())->label('Only for')->placeholder('Everyone'),
                TextColumn::make('expires_at')->label('Until')->placeholder('Always')->dateTime()->sortable(),
            ])
            ->recordActions([
                EditAction::make()->slideOver(),
                DeleteAction::make(),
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
            'index' => ManageIpAddressWhitelists::route('/'),
        ];
    }

    private static function userTitle(): string
    {
        return config()->string('whitelist.user.title_attribute');
    }

    /**
     * @param  callable(EntryAction): string  $value
     *
     * @return array<string, string>
     */
    private static function actionValues(callable $value): array
    {
        return collect(EntryAction::cases())
            ->mapWithKeys(fn (EntryAction $action): array => [$action->value => $value($action)])
            ->all();
    }
}
