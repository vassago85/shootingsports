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
                Section::make('Mode')
                    ->columnSpanFull()
                    ->description(fn (): string => PaystackSettings::activeMode() === 'test'
                        ? 'Test mode is on. Every payment screen says payments are in test mode, and no real money moves.'
                        : 'Live mode. Real cards are charged.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('test_mode')
                            ->label('Test mode')
                            ->helperText('On: uses the test keys below and shows a test-mode notice on every payment screen. Off: uses the live keys.'),
                        Toggle::make('pro_sales_open')
                            ->label('Pro sales open')
                            ->helperText('Off: /upgrade shows "Pro is coming" and the waitlist. On: shooters can buy Pro once the active secret key and monthly plan code are set.'),
                    ]),

                $this->keySection('test', 'Test keys', 'From the Test tab of Settings → API Keys & Webhooks in the Paystack dashboard.'),
                $this->keySection('live', 'Live keys', 'From the Live tab. Paystack only issues these once your business is verified.'),

                Section::make('Webhooks')
                    ->columnSpanFull()
                    ->description(fn (): string => 'Set the webhook URL to '.route('paystack.webhook').' on both the Test and Live tabs in the Paystack dashboard.')
                    ->schema([
                        TextInput::make('webhook_secret')
                            ->label('Webhook signing secret (optional)')
                            ->helperText('Leave blank: Paystack signs webhooks with the active secret key.')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->placeholder(fn (): string => $this->secretPlaceholder('webhook_secret'))
                            ->maxLength(255),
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
            ->body(PaystackSettings::activeMode() === 'test' ? 'Test mode is on.' : 'Live mode is on.')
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
                ->label(fn (): string => 'Create Pro plans ('.PaystackSettings::activeMode().')')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription(fn (): string => 'Finds or creates the Pro plans on your Paystack '.PaystackSettings::activeMode().' account at the prices in config/plans.php, then saves their codes under '.ucfirst(PaystackSettings::activeMode()).' keys. Safe to run again. Save the '.PaystackSettings::activeMode().' secret key first.')
                ->action(function (): void {
                    if (blank(config('services.paystack.secret_key'))) {
                        Notification::make()
                            ->title('Save the '.PaystackSettings::activeMode().' secret key first')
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

    private function keySection(string $mode, string $heading, string $description): Section
    {
        return Section::make($heading)
            ->columnSpanFull()
            ->description($description.' Secret keys are stored encrypted.')
            ->columns(2)
            ->schema([
                TextInput::make("{$mode}_public_key")
                    ->label('Public key')
                    ->placeholder("pk_{$mode}_…")
                    ->regex("/^pk_{$mode}_\\S+$/")
                    ->validationMessages(['regex' => ucfirst($mode)." public keys start with pk_{$mode}_."])
                    ->maxLength(255),
                TextInput::make("{$mode}_secret_key")
                    ->label('Secret key')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->placeholder(fn (): string => $this->secretPlaceholder("{$mode}_secret_key"))
                    ->regex("/^sk_{$mode}_\\S+$/")
                    ->validationMessages(['regex' => ucfirst($mode)." secret keys start with sk_{$mode}_."])
                    ->maxLength(255),
                TextInput::make("{$mode}_plan_monthly")
                    ->label('Pro monthly plan code')
                    ->placeholder('PLN_…')
                    ->helperText('Checkout needs this one.')
                    ->regex('/^PLN_\S+$/')
                    ->validationMessages(['regex' => 'Plan codes start with PLN_.'])
                    ->maxLength(255),
                TextInput::make("{$mode}_plan_annual")
                    ->label('Pro annual plan code (optional)')
                    ->placeholder('PLN_…')
                    ->regex('/^PLN_\S+$/')
                    ->validationMessages(['regex' => 'Plan codes start with PLN_.'])
                    ->maxLength(255),
            ]);
    }

    private function fillForm(): void
    {
        $settings = PaystackSettings::details();

        foreach (['test_secret_key', 'live_secret_key', 'webhook_secret'] as $secret) {
            $settings[$secret] = '';
        }

        $this->form->fill($settings);
    }

    private function secretPlaceholder(string $key): string
    {
        return filled(PaystackSettings::details()[$key] ?? null)
            ? 'Saved. Leave blank to keep the current value'
            : 'Not set';
    }
}
