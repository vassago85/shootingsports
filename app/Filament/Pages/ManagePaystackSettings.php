<?php

namespace App\Filament\Pages;

use App\Services\Paystack\PaystackClient;
use App\Support\PaystackSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;
use UnitEnum;

class ManagePaystackSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.pages.manage-paystack-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $navigationLabel = 'Paystack';

    protected static ?string $title = 'Paystack';

    /**
     * Reached from the Settings landing page, not the top-level nav.
     */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_staff;
    }

    public function mount(): void
    {
        $this->fillForm();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('API keys')
                    ->columnSpanFull()
                    ->description(fn (): string => $this->keysDescription())
                    ->columns(2)
                    ->schema([
                        TextInput::make('public_key')
                            ->label('Public key')
                            ->placeholder('pk_test_… or pk_live_…')
                            ->regex('/^pk_(test|live)_\S+$/')
                            ->validationMessages(['regex' => 'Public keys start with pk_test_ or pk_live_.'])
                            ->maxLength(255),
                        TextInput::make('secret_key')
                            ->label('Secret key')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->placeholder(fn (): string => $this->secretPlaceholder('secret_key'))
                            ->regex('/^sk_(test|live)_\S+$/')
                            ->validationMessages(['regex' => 'Secret keys start with sk_test_ or sk_live_.'])
                            ->maxLength(255),
                        TextInput::make('webhook_secret')
                            ->label('Webhook signing secret (optional)')
                            ->helperText('Leave blank: Paystack signs webhooks with the secret key.')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->placeholder(fn (): string => $this->secretPlaceholder('webhook_secret'))
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),

                Section::make('Pro plans')
                    ->columnSpanFull()
                    ->description('Plan codes from Paystack (PLN_…). Use "Create Pro plans" above to make them and fill these in for you. Checkout needs the monthly plan; annual is optional.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('plan_monthly')
                            ->label('Monthly plan code')
                            ->placeholder('PLN_…')
                            ->regex('/^PLN_\S+$/')
                            ->validationMessages(['regex' => 'Plan codes start with PLN_.'])
                            ->maxLength(255),
                        TextInput::make('plan_annual')
                            ->label('Annual plan code')
                            ->placeholder('PLN_…')
                            ->regex('/^PLN_\S+$/')
                            ->validationMessages(['regex' => 'Plan codes start with PLN_.'])
                            ->maxLength(255),
                    ]),

                Section::make('Pro sales')
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('pro_sales_open')
                            ->label('Pro sales open')
                            ->helperText('Off: /upgrade shows "Pro is coming" and the waitlist. On: shooters can buy Pro, once the secret key and monthly plan code are set.'),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        PaystackSettings::save($this->form->getState());
        $this->fillForm();

        Notification::make()
            ->title('Paystack settings saved')
            ->success()
            ->send();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('createPlans')
                ->label('Create Pro plans')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Finds or creates the Pro plans on the connected Paystack account at the prices in config/plans.php, then saves their codes here. Safe to run again. Save your secret key first.')
                ->action(function (): void {
                    if (blank(config('services.paystack.secret_key'))) {
                        Notification::make()
                            ->title('Save the secret key first')
                            ->warning()
                            ->send();

                        return;
                    }

                    try {
                        $codes = PaystackSettings::createProPlans(new PaystackClient);
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Paystack did not accept the request')
                            ->body($e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();

                        return;
                    }

                    $this->fillForm();

                    Notification::make()
                        ->title($codes === [] ? 'No priced Pro plans to create' : 'Pro plans ready')
                        ->body(collect($codes)->map(fn (string $code, string $cycle): string => ucfirst($cycle).': '.$code)->implode("\n"))
                        ->success()
                        ->send();
                }),
        ];
    }

    private function fillForm(): void
    {
        $settings = PaystackSettings::details();
        $settings['secret_key'] = '';
        $settings['webhook_secret'] = '';

        $this->form->fill($settings);
    }

    private function keysDescription(): string
    {
        $mode = PaystackSettings::mode(PaystackSettings::details()['secret_key']);

        $status = match ($mode) {
            'live' => 'Live mode: real cards are charged.',
            'test' => 'Test mode: no real money moves.',
            default => 'No secret key saved yet.',
        };

        return $status.' Keys come from the Paystack dashboard under Settings → API Keys & Webhooks. Set the webhook URL there to '.route('paystack.webhook').'. Secrets are stored encrypted.';
    }

    private function secretPlaceholder(string $key): string
    {
        return filled(PaystackSettings::details()[$key])
            ? 'Saved. Leave blank to keep the current value'
            : 'Not set';
    }
}
