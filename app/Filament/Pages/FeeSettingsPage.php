<?php

namespace App\Filament\Pages;

use App\Models\FeeSetting;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class FeeSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Facturation';

    protected static ?int $navigationSort = 9;

    protected static ?string $title = 'Frais Mobile Money';

    protected static ?string $slug = 'frais';

    protected string $view = 'filament.fee-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::guard('staff')->user();

        return $user !== null && $user->can('payments.update');
    }

    public function mount(): void
    {
        $settings = FeeSetting::current();
        $this->form->fill([
            ...$settings->only(array_keys(FeeSetting::DEFAULTS)),
            'collection_rate' => $settings->collection_rate * 100,
            'withdrawal_rate' => $settings->withdrawal_rate * 100,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Paramètres')->columns(2)->schema([
                TextInput::make('collection_rate')->label('Taux d’encaissement')->suffix('%')->numeric()->minValue(0)->maxValue(20)->required(),
                TextInput::make('collection_min')->label('Minimum d’encaissement')->suffix('FCFA')->integer()->minValue(0)->required(),
                TextInput::make('withdrawal_rate')->label('Taux de retrait')->suffix('%')->numeric()->minValue(0)->maxValue(20)->required(),
                TextInput::make('withdrawal_fixed')->label('Frais fixe de retrait')->suffix('FCFA')->integer()->minValue(0)->required(),
                TextInput::make('batch_size')->label('Paiements par retrait (k)')->integer()->minValue(1)->required(),
                TextInput::make('rounding_step')->label('Pas d’arrondi')->suffix('FCFA')->integer()->minValue(1)->required(),
                TextInput::make('small_amount_threshold')->label('Seuil « petit montant »')->suffix('FCFA')->integer()->minValue(0)->required(),
            ]),
        ]);
    }

    /** @return array<int, Action> */
    protected function getFormActions(): array
    {
        return [Action::make('save')->label('Enregistrer')->submit('save')];
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $data['collection_rate'] = (float) $data['collection_rate'] / 100;
        $data['withdrawal_rate'] = (float) $data['withdrawal_rate'] / 100;

        FeeSetting::current()->update($data);

        Notification::make()->title('Frais enregistrés')->success()->send();
    }
}
