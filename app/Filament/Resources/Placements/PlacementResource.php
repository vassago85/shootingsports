<?php

namespace App\Filament\Resources\Placements;

use App\Enums\AdPage;
use App\Enums\Division;
use App\Enums\PlacementSlot;
use App\Filament\Resources\Placements\Pages\CreatePlacement;
use App\Filament\Resources\Placements\Pages\EditPlacement;
use App\Filament\Resources\Placements\Pages\ListPlacements;
use App\Models\AdSlot;
use App\Models\Placement;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use UnitEnum;

class PlacementResource extends Resource
{
    protected static ?string $model = Placement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = 30;

    protected static ?string $navigationLabel = 'Advertising';

    protected static ?string $pluralModelLabel = 'Advertising';

    protected static ?string $modelLabel = 'placement';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Booking')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('provider_id')
                            ->relationship('provider', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('ad_slot_id')
                            ->label('Ad slot')
                            ->relationship(
                                name: 'adSlot',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn ($query) => $query->where('is_active', true)->orderBy('page'),
                            )
                            ->searchable()
                            ->preload()
                            ->helperText('Catalog entry sets page + list price. Slot below must match.'),
                        Select::make('slot')
                            ->options(PlacementSlot::class)
                            ->required(),
                        Select::make('division')
                            ->options(Division::class)
                            ->placeholder('Not a division advert')
                            ->helperText('With no sports selected, this is the advert for the whole division. A Handgun advert stays off Shotgun.'),
                        Select::make('disciplines')
                            ->relationship('disciplines', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->helperText('Sports for this advert. One booking can cover several: Precision Rifle, PRS, PR22, and NRL Hunter share a PRS advert; Gong Shooting is its own; F-Class and Benchrest share one. It shows on those sports and their matches, under the division advert.')
                            ->columnSpanFull(),
                        DatePicker::make('starts_on')->required(),
                        DatePicker::make('ends_on')
                            ->required()
                            ->rules([
                                static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    self::validateMinimumTerm($attribute, $value, $fail, $get);
                                },
                            ]),
                        TextInput::make('rate_cents')
                            ->label('Invoiced rate (cents)')
                            ->numeric()
                            ->required()
                            ->default(0),
                        Toggle::make('is_active')
                            ->default(true)
                            ->required()
                            ->rules([
                                static fn (Get $get, ?Placement $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                                    self::validateMaxConcurrentBrands($attribute, $value, $fail, $get, $record);
                                },
                            ]),
                    ]),
                Section::make('Creative')
                    ->columnSpanFull()
                    ->description('One creative swap per calendar month on the rate-card slots. The swap is detected by comparing image, headline, body, and click URL against the saved booking; changing any one of them restamps "Creative last replaced on" and locks further swaps until the next month starts.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('headline')->maxLength(120)->columnSpanFull(),
                        Textarea::make('body')->rows(3)->columnSpanFull(),
                        FileUpload::make('image_path')
                            ->label('Image')
                            ->disk('media')
                            ->directory('placements')
                            ->image()
                            ->maxSize(2048),
                        TextInput::make('click_url')
                            ->label('Click URL')
                            ->url()
                            ->maxLength(500),
                        DatePicker::make('creative_replaced_on')
                            ->label('Creative last replaced on')
                            ->disabled()
                            ->helperText('Stamped automatically when any creative field changes on a rate-card slot.'),
                    ]),
                Section::make('Counters')
                    ->columnSpanFull()
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextInput::make('impressions')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Counted when the advert is shown. Saving this form does not change it.'),
                        TextInput::make('clicks')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Counted when someone follows the advert.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_on', 'desc')
            ->columns([
                // Phase 2.2: default view fits the window — provider,
                // slot, headline, derived Status, dates, actions.
                // Rate / impressions / clicks move behind the toggle.
                TextColumn::make('provider.name')->searchable()->sortable(),
                TextColumn::make('adSlot.name')->label('Slot catalogue')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('slot')->badge(),
                TextColumn::make('headline')
                    ->limit(30)
                    ->placeholder('— no headline —')
                    ->color(fn (?string $state): ?string => $state === null || trim($state) === '' ? 'warning' : null),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Placement $record): string => self::statusLabel($record))
                    ->color(fn (string $state): string => match ($state) {
                        'Live' => 'success',
                        'Scheduled' => 'info',
                        'Ended' => 'gray',
                        'Inactive' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('starts_on')->date()->sortable(),
                TextColumn::make('ends_on')->date()->sortable(),
                TextColumn::make('impressions')->numeric()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('clicks')->numeric()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('rate_cents')
                    ->label('Rate')
                    ->formatStateUsing(fn (?int $state): string => 'R '.number_format(($state ?? 0) / 100, 0, '.', ' '))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')->boolean()->toggleable(isToggledHiddenByDefault: true),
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
            'index' => ListPlacements::route('/'),
            'create' => CreatePlacement::route('/create'),
            'edit' => EditPlacement::route('/{record}/edit'),
        ];
    }

    /**
     * Minimum-term guard. Discipline sponsor and Cat B bookings are
     * sold with a 6-month minimum (or 12 months prepaid as 10 — still
     * at least 6 months long). Any shorter window is a staff mistake.
     */
    public static function validateMinimumTerm(string $attribute, mixed $value, Closure $fail, Get $get): void
    {
        if (! self::slotRequiresTerm((int) $get('ad_slot_id'))) {
            return;
        }

        $startsOn = $get('starts_on');

        if (blank($startsOn) || blank($value)) {
            return;
        }

        $start = Carbon::parse((string) $startsOn)->startOfDay();
        $end = Carbon::parse((string) $value)->startOfDay();
        $minimumMonths = (int) (config('advertising.products.division_sponsor.term_months') ?? 6);

        if ($end->lessThan($start->copy()->addMonths($minimumMonths))) {
            $fail("Discipline and Cat B bookings run at least {$minimumMonths} months. Pick a later end date or shorten this to a non-rate-card slot.");
        }
    }

    /**
     * Rotation guard for the discipline sponsor and Cat B slots. At
     * most `rotation.max_brands_per_slot` concurrent bookings can be
     * active on the same (slot, division) pair.
     */
    public static function validateMaxConcurrentBrands(string $attribute, mixed $value, Closure $fail, Get $get, ?Placement $record): void
    {
        if (! (bool) $value) {
            // Toggling off cannot push the slot over the cap.
            return;
        }

        $slotId = (int) $get('ad_slot_id');

        if (! self::slotRequiresTerm($slotId)) {
            return;
        }

        $startsOn = $get('starts_on');
        $endsOn = $get('ends_on');

        if (blank($startsOn) || blank($endsOn)) {
            return;
        }

        $division = $get('division');
        $max = (int) (config('advertising.rotation.max_brands_per_slot') ?? 3);

        $query = Placement::query()
            ->where('ad_slot_id', $slotId)
            ->where('is_active', true)
            ->whereDate('starts_on', '<=', $endsOn)
            ->whereDate('ends_on', '>=', $startsOn);

        if (blank($division)) {
            $query->whereNull('division');
        } else {
            $query->where('division', $division);
        }

        if ($record instanceof Placement && $record->exists) {
            $query->whereKeyNot($record->getKey());
        }

        if ($query->count() >= $max) {
            $divisionLabel = blank($division) ? 'this slot' : 'this division';
            $fail("{$divisionLabel} is already running {$max} brands in that window. Pick a different slot, shorten the dates so they do not overlap, or deactivate one of the other bookings.");
        }
    }

    private static function slotRequiresTerm(?int $slotId): bool
    {
        if (! $slotId) {
            return false;
        }

        $slot = AdSlot::query()->find($slotId);

        if (! $slot instanceof AdSlot) {
            return false;
        }

        $page = $slot->page instanceof AdPage ? $slot->page->value : (string) $slot->page;
        $slotValue = $slot->slot instanceof PlacementSlot ? $slot->slot->value : (string) $slot->slot;

        return $page === AdPage::Disciplines->value
            && in_array($slotValue, [
                PlacementSlot::CategorySponsor->value,
                PlacementSlot::CatB->value,
            ], true);
    }

    /**
     * Human one-word status derived from `is_active` + the booking
     * window. "Live" and "Scheduled" are the two states the ad team
     * cares about day-to-day; "Ended" reads cleaner than letting a
     * row look live three months after its end date.
     */
    public static function statusLabel(Placement $placement): string
    {
        if (! $placement->is_active) {
            return 'Inactive';
        }

        $today = today();
        if ($placement->starts_on !== null && $placement->starts_on->greaterThan($today)) {
            return 'Scheduled';
        }
        if ($placement->ends_on !== null && $placement->ends_on->lessThan($today)) {
            return 'Ended';
        }

        return 'Live';
    }
}
