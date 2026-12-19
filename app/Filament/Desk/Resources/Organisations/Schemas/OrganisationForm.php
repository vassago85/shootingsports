<?php

namespace App\Filament\Desk\Resources\Organisations\Schemas;

use App\Enums\ClubMemberCategory;
use App\Enums\OrganisationType;
use App\Enums\Province;
use App\Models\Organisation;
use App\Models\User;
use App\Support\MembershipCustomFields;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class OrganisationForm
{
    /**
     * Repeater holds a string in the UI; stored as list<string>.
     *
     * @return list<string>
     */
    public static function parseOptionsField(mixed $state): array
    {
        if (is_array($state)) {
            return array_values(array_filter(array_map('strval', $state), fn (string $v): bool => $v !== ''));
        }

        if (! is_string($state) || $state === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $state)), fn (string $v): bool => $v !== ''));
    }

    public static function flattenOptionsField(mixed $state): string
    {
        if (is_array($state)) {
            return implode(', ', array_map('strval', $state));
        }

        return (string) $state;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Listing')
                    ->columnSpanFull()
                    ->description('New listings are saved as draft. Staff publish them to the public directory.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->columnSpanFull()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set, mixed $livewire): void {
                                if ($livewire instanceof CreateRecord && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),
                        TextInput::make('slug')
                            ->columnSpanFull()
                            ->helperText('Auto-generated from the name. Edit only if you need a custom URL.')
                            ->unique(ignoreRecord: true)
                            ->rules(['alpha_dash']),
                        TextInput::make('short_name')
                            ->helperText('Optional short label for tight layouts.'),
                        Select::make('type')
                            ->options([
                                OrganisationType::Club->value => 'Club',
                                OrganisationType::Association->value => 'Association',
                                OrganisationType::Series->value => 'Series (recurring match brand)',
                            ])
                            ->required()
                            ->default(OrganisationType::Club->value)
                            ->helperText('Use Series for branded monthly matches that are not a formal club (e.g. Royal Flush).'),
                        Select::make('province')
                            ->options(Province::class),
                        TextInput::make('town'),
                        TextInput::make('address')
                            ->label('Street address')
                            ->maxLength(500)
                            ->columnSpanFull()
                            ->helperText('Street and suburb. Town and province stay in the fields above.'),
                        Toggle::make('visitors_welcome')
                            ->label('Visitors welcome')
                            ->inline(false)
                            ->default(false),
                        Textarea::make('description')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

                Section::make('Contact')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('email')
                            ->email(),
                        TextInput::make('phone')
                            ->tel(),
                        TextInput::make('website_url')
                            ->url()
                            ->columnSpanFull(),
                        TextInput::make('facebook_url')
                            ->label('Facebook URL')
                            ->url()
                            ->placeholder('https://www.facebook.com/your-page')
                            ->columnSpanFull(),
                        TextInput::make('instagram_url')
                            ->label('Instagram URL')
                            ->url()
                            ->placeholder('https://www.instagram.com/your-handle')
                            ->columnSpanFull(),
                        TextInput::make('whatsapp_url')
                            ->label('WhatsApp link')
                            ->url()
                            ->placeholder('https://chat.whatsapp.com/... or https://wa.me/27...')
                            ->helperText('Group invite or wa.me link. Shown as a chat button on the public page.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Membership register')
                    ->columnSpanFull()
                    ->description('Turn on to manage members for this club in Desk. Applications only open when both switches are on.')
                    ->columns(2)
                    ->visible(function (?Organisation $record): bool {
                        $user = Auth::user();

                        if (! $user instanceof User) {
                            return false;
                        }

                        // On create the section is visible to any user
                        // who could manage a members register anywhere.
                        // On edit it is only shown for clubs the user
                        // actually manages, so a match director without
                        // the member-admin role never sees these toggles.
                        return $record === null
                            ? ($user->is_staff || $user->holdsAnyMemberManagingRole())
                            : $user->canManageClubMembers($record);
                    })
                    ->schema([
                        Toggle::make('membership_enabled')
                            ->label('Enable member register')
                            ->inline(false)
                            ->live()
                            ->default(false),
                        Toggle::make('accepts_applications')
                            ->label('Accept online applications')
                            ->helperText('Shows an Apply to join button on the public club page.')
                            ->inline(false)
                            ->disabled(fn (Get $get): bool => ! (bool) $get('membership_enabled'))
                            ->default(false),
                        Toggle::make('membership_online_payments')
                            ->label('Accept online payments (Paystack)')
                            ->helperText('Members can pay their invoice online. Offline payments still work alongside this.')
                            ->inline(false)
                            ->disabled(fn (Get $get): bool => ! (bool) $get('membership_enabled'))
                            ->default(false),
                        Textarea::make('membership_eft_instructions')
                            ->label('EFT / offline payment instructions')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull()
                            ->helperText('Shown to members on their renewal invoice. Include banking details, reference format, etc.'),
                    ]),

                Section::make('Membership fees')
                    ->columnSpanFull()
                    ->description('Prices per category. Issued invoices snapshot the amount at the moment of issue, so later changes do not rewrite history.')
                    ->visible(function (?Organisation $record): bool {
                        $user = Auth::user();

                        if (! $user instanceof User) {
                            return false;
                        }

                        return $record !== null && $user->canManageClubMembers($record);
                    })
                    ->schema([
                        Repeater::make('membershipFees')
                            ->relationship('membershipFees')
                            ->label('Fees')
                            ->columns(3)
                            ->schema([
                                Select::make('category')
                                    ->options(ClubMemberCategory::class)
                                    ->required()
                                    ->distinct(),
                                TextInput::make('amount_cents')
                                    ->label('Amount')
                                    ->prefix('R')
                                    ->numeric()
                                    ->inputMode('decimal')
                                    ->step('0.01')
                                    ->minValue(0)
                                    ->required()
                                    ->helperText('What a member in this category pays per year.')
                                    // Stored as cents; the form talks to a secretary
                                    // in rand so the first person who means R600 does
                                    // not type 600 and bill their club R6 a head.
                                    ->formatStateUsing(fn (?int $state): ?string => $state === null
                                        ? null
                                        : number_format($state / 100, 2, '.', ''))
                                    ->dehydrateStateUsing(fn (null|string|int|float $state): int => (int) round(((float) $state) * 100)),
                                Toggle::make('active')
                                    ->inline(false)
                                    ->default(true),
                            ])
                            ->addActionLabel('Add fee')
                            ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => $data)
                            ->mutateRelationshipDataBeforeSaveUsing(fn (array $data): array => $data)
                            ->deleteAction(fn ($action) => $action->requiresConfirmation()),
                    ]),

                Section::make('Custom membership fields')
                    ->columnSpanFull()
                    ->description('Extra data you want to collect on every member — e.g. SA ID, dietary notes, firearms status. Shown on the apply form and the member edit screen.')
                    ->visible(function (?Organisation $record): bool {
                        $user = Auth::user();

                        if (! $user instanceof User) {
                            return false;
                        }

                        return $record !== null && $user->canManageClubMembers($record);
                    })
                    ->schema([
                        Repeater::make('membership_custom_fields')
                            ->label('Fields')
                            ->columns(2)
                            ->default([])
                            ->schema([
                                TextInput::make('key')
                                    ->required()
                                    ->rules(['alpha_dash'])
                                    ->maxLength(60),
                                TextInput::make('label')
                                    ->required()
                                    ->maxLength(120),
                                Select::make('type')
                                    ->options(array_combine(MembershipCustomFields::TYPES, MembershipCustomFields::TYPES))
                                    ->default('text')
                                    ->required(),
                                Toggle::make('required')
                                    ->inline(false)
                                    ->default(false),
                                TextInput::make('options')
                                    ->label('Options (comma-separated, for Select only)')
                                    ->columnSpanFull()
                                    ->placeholder('yes, no, maybe')
                                    ->dehydrateStateUsing(fn ($state): array => self::parseOptionsField($state))
                                    ->afterStateHydrated(fn ($component, $state) => $component->state(self::flattenOptionsField($state))),
                            ])
                            ->addActionLabel('Add field')
                            ->reorderable()
                            ->collapsible(),
                    ]),

                Section::make('Logo')
                    ->columnSpanFull()
                    ->description('Stored on the media volume (extra HDD in production). Square PNG or JPEG works best.')
                    ->schema([
                        FileUpload::make('logo_path')
                            ->label('Logo')
                            ->disk('media')
                            ->directory('organisation-logos')
                            ->visibility('public')
                            ->image()
                            ->imageEditor()
                            ->imageResizeMode('cover')
                            ->imageResizeTargetWidth(512)
                            ->imageResizeTargetHeight(512)
                            ->maxSize(3072)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                    ]),

                Section::make('Photos')
                    ->columnSpanFull()
                    ->description('Up to 5 photos of your club or clubhouse. The first one becomes the public club page banner. Drag to reorder.')
                    ->schema([
                        FileUpload::make('image_paths')
                            ->label('Photos')
                            ->disk('media')
                            ->directory('organisation-photos')
                            ->visibility('public')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->panelLayout('grid')
                            ->maxFiles(5)
                            ->maxSize(4096)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->helperText('JPEG, PNG, or WebP, up to 4 MB each.'),
                    ]),
            ]);
    }
}
