<?php

namespace App\Filament\Resources\PartnerSites;

use App\Filament\Resources\PartnerSites\Pages\CreatePartnerSite;
use App\Filament\Resources\PartnerSites\Pages\EditPartnerSite;
use App\Filament\Resources\PartnerSites\Pages\ListPartnerSites;
use App\Models\PartnerSite;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Staff-only admin for the "partner sites" that may create card
 * checkouts through /api/partner/v1. PPRC is the first; any new row
 * created here hands the partner a key_id, signing_secret and
 * webhook_secret — the secrets are shown once on Create and can be
 * re-rotated from the Edit page.
 */
class PartnerSiteResource extends Resource
{
    protected static ?string $model = PartnerSite::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Partner sites';

    protected static ?string $modelLabel = 'partner site';

    protected static ?string $pluralModelLabel = 'partner sites';

    public static function canAccess(): bool
    {
        return self::userIsStaff();
    }

    public static function canViewAny(): bool
    {
        return self::userIsStaff();
    }

    public static function canCreate(): bool
    {
        return self::userIsStaff();
    }

    public static function canEdit($record): bool
    {
        return self::userIsStaff();
    }

    public static function canDelete($record): bool
    {
        return self::userIsStaff();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Partner')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120)
                            ->helperText('As shown in logs and the pay page footer.'),
                        Select::make('organisation_id')
                            ->label('Default payee organisation')
                            ->relationship(name: 'organisation', titleAttribute: 'name')
                            ->searchable()
                            ->required()
                            ->helperText('Payouts land in this organisation\'s Paystack subaccount unless the partner overrides with a child slug.'),
                    ]),

                Section::make('Delivery')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('webhook_url')
                            ->label('Partner webhook URL')
                            ->required()
                            ->url()
                            ->maxLength(255)
                            ->helperText('Where we POST the signed checkout.paid notification. HTTPS only in production.'),
                        TextInput::make('allowed_return_host')
                            ->label('Allowed return host')
                            ->required()
                            ->maxLength(120)
                            ->helperText('Return URLs the partner passes to /api/partner/v1/checkouts must match this host exactly.'),
                        Toggle::make('active')
                            ->label('Active')
                            ->helperText('Toggle off to kill all traffic from this partner (401 everything) without deleting the row.'),
                    ]),

                Section::make('Credentials')
                    ->columnSpanFull()
                    ->columns(2)
                    ->description('Generated on save. Hand the key_id and signing_secret to the partner for outbound calls; the webhook_secret for verifying our incoming signatures.')
                    ->schema([
                        TextInput::make('key_id')
                            ->label('Key ID (public)')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Shown in the partner\'s X-Partner-Key header.'),
                        TextInput::make('signing_secret')
                            ->label('Signing secret')
                            ->disabled()
                            ->dehydrated(false)
                            ->password()
                            ->revealable()
                            ->helperText('Partner signs requests to us with this.'),
                        TextInput::make('webhook_secret')
                            ->label('Webhook secret')
                            ->disabled()
                            ->dehydrated(false)
                            ->password()
                            ->revealable()
                            ->helperText('We sign checkout.paid notifications to the partner with this.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('organisation.name')
                    ->label('Default payee')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('key_id')
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('allowed_return_host')
                    ->label('Return host')
                    ->toggleable(),
                IconColumn::make('active')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->dateTime('j M Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartnerSites::route('/'),
            'create' => CreatePartnerSite::route('/create'),
            'edit' => EditPartnerSite::route('/{record}/edit'),
        ];
    }

    private static function userIsStaff(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->is_staff === true;
    }
}
