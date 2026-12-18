<?php

namespace App\Filament\Resources\Venues;

use App\Enums\GautengMetro;
use App\Enums\GeocodeSource;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\ProviderTier;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Enums\VerificationState;
use App\Filament\Actions\MarkVerifiedBulkAction;
use App\Filament\Actions\MergeVenuesBulkAction;
use App\Filament\Resources\Venues\Pages\CreateVenue;
use App\Filament\Resources\Venues\Pages\EditVenue;
use App\Filament\Resources\Venues\Pages\ListVenues;
use App\Filament\Support\ListingStatusBadge;
use App\Models\Venue;
use App\Rules\CommaSeparatedEmails;
use App\Rules\NotAProvinceName;
use App\Support\CoordinatePaste;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

class VenueResource extends Resource
{
    protected static ?string $model = Venue::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Directory';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('labels.ranges_nav');
    }

    public static function getModelLabel(): string
    {
        return __('labels.range');
    }

    public static function getPluralModelLabel(): string
    {
        return __('labels.ranges');
    }

    /**
     * @return array<int, string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'town'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Set $set, mixed $livewire): void {
                        if ($livewire instanceof CreateRecord && filled($state)) {
                            $set('slug', Str::slug($state));
                        }
                    }),
                TextInput::make('slug')
                    ->helperText('Auto-generated from the name. Edit only if you need a custom URL.')
                    ->unique(ignoreRecord: true)
                    ->rules(['nullable', 'alpha_dash'])
                    ->dehydrateStateUsing(function (?string $state, Get $get): ?string {
                        if (filled($state)) {
                            return $state;
                        }

                        $name = $get('name');

                        return is_string($name) && $name !== '' ? Str::slug($name) : null;
                    }),
                Select::make('province')
                    ->options(Province::class)
                    ->required(),
                TextInput::make('town')
                    ->required()
                    ->rule(new NotAProvinceName),
                Select::make('metro')
                    ->options(GautengMetro::class),
                TextInput::make('coordinate_paste')
                    ->label('Paste coordinates')
                    ->helperText('Paste from Google Maps, e.g. -25.952912873030343, 28.486456735843475')
                    ->dehydrated(false)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        $parsed = CoordinatePaste::parse($state);

                        if ($parsed === null) {
                            return;
                        }

                        $set('lat', $parsed['lat']);
                        $set('lng', $parsed['lng']);
                        $set('coordinate_paste', null);
                    }),
                TextInput::make('lat')
                    ->numeric()
                    ->helperText('Saving lat/lng marks the pin as staff-locked so imports never overwrite it.'),
                TextInput::make('lng')
                    ->numeric(),
                Select::make('geocode_source')
                    ->options(GeocodeSource::class)
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Set automatically: nominatim / staff / google.'),
                Textarea::make('address')
                    ->columnSpanFull(),
                TextInput::make('max_distance_m')
                    ->numeric(),
                TextInput::make('bay_count')
                    ->numeric(),
                // No auto-fill: "Guest by arrangement" used to be the
                // default on every new venue, which meant the public
                // page claimed guest access on every listing whether
                // an operator ever confirmed it or not. Staff must
                // pick a value explicitly; the DB column is NOT NULL
                // so the field stays `required` here.
                Select::make('access')
                    ->options(VenueAccess::class)
                    ->native(false)
                    ->placeholder('Pick one')
                    ->required(),
                TextInput::make('day_fee_cents')
                    ->numeric(),
                Textarea::make('description')
                    ->label('About')
                    ->helperText('Public profile on the range page.')
                    ->columnSpanFull(),
                TextInput::make('website_url')
                    ->label('Website')
                    ->url()
                    ->columnSpanFull(),
                TextInput::make('email')
                    ->label('Enquiry email')
                    ->rule(new CommaSeparatedEmails)
                    ->helperText('One or more addresses, separated by commas. Listing enquiries are sent to each one. Not shown on the public page.')
                    ->columnSpanFull(),
                Textarea::make('facilities')
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->helperText('Staff only. Not shown on the public page.')
                    ->columnSpanFull(),
                FileUpload::make('logo_path')
                    ->label('Logo')
                    ->disk('media')
                    ->directory('range-logos')
                    ->visibility('public')
                    ->image()
                    ->maxSize(2048)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->helperText('Club or range mark, shown beside the profile.')
                    ->columnSpanFull(),
                FileUpload::make('image_paths')
                    ->label('Photos')
                    ->disk('media')
                    ->directory('range-images')
                    ->visibility('public')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->panelLayout('grid')
                    ->maxFiles(8)
                    ->maxSize(4096)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->helperText('Photos of the range. The first one is the cover on the ranges list. JPEG, PNG, or WebP, up to 4 MB each.')
                    ->columnSpanFull(),
                Select::make('tier')
                    ->options(ProviderTier::class)
                    ->default('free')
                    ->required()
                    ->helperText('Paid listing for ranges only — clubs stay free.'),
                Select::make('status')
                    ->options(ListingStatus::class)
                    ->default('pending')
                    ->required(),
                Select::make('verification_state')
                    ->options(VerificationState::class)
                    ->default('unconfirmed')
                    ->required(),
                DateTimePicker::make('last_verified_at'),
                TextInput::make('claimed_by')
                    ->numeric(),
                Select::make('source')
                    ->options(ListingSource::class)
                    ->default('staff')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultPaginationPageOption(25)
            ->columns([
                // Default-visible shortlist per the Phase 1 brief:
                // name, town, province, GPS, status, verification.
                // Everything else is toggleable and hidden by default.
                ImageColumn::make('image_paths')
                    ->label('Photo')
                    ->disk('media')
                    ->getStateUsing(fn (Venue $record): ?string => collect($record->image_paths)->first())
                    ->imageSize(40)
                    ->square()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('town')
                    ->searchable(),
                TextColumn::make('province')
                    ->badge()
                    ->searchable(),
                // Phase 2.2: GPS reads as "No" with a danger badge
                // only when it is missing — a "Yes" badge on every
                // row is just visual noise. Count of missing GPS is
                // already surfaced on the Today dashboard.
                IconColumn::make('has_gps')
                    ->label('GPS')
                    ->getStateUsing(fn (Venue $record): bool => $record->hasCoordinates())
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedMapPin)
                    ->falseIcon(Heroicon::OutlinedExclamationTriangle)
                    ->trueColor('gray')
                    ->falseColor('danger')
                    ->tooltip(fn (Venue $record): ?string => $record->hasCoordinates() ? null : 'Missing GPS coordinates'),
                // Phase 2.2: one combined badge replaces the old
                // Status + Verification pair.
                ListingStatusBadge::make(),
                TextColumn::make('tier')
                    ->badge()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('metro')
                    ->badge()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('access')
                    ->badge()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('day_fee_cents')
                    ->label('Day fee')
                    ->money('ZAR', divideBy: 100)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('max_distance_m')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('bay_count')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('lat')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('lng')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('slug')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('source')
                    ->badge()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('claimed_by')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_verified_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('on_public_register')
                    ->label('On the public register')
                    ->query(fn (Builder $query, array $data): Builder => ($data['isActive'] ?? false)
                        ? $query->published()
                        : $query),
                SelectFilter::make('verification_state')->options(VerificationState::class),
                SelectFilter::make('province')->options(Province::class),
                Filter::make('missing_gps')
                    ->label('Missing GPS')
                    ->query(fn (Builder $query, array $data): Builder => ($data['isActive'] ?? false)
                        ? $query->missingGps()
                        : $query),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    MergeVenuesBulkAction::make(),
                    MarkVerifiedBulkAction::make(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVenues::route('/'),
            'create' => CreateVenue::route('/create'),
            'edit' => EditVenue::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
