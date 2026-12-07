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
                TextInput::make('collection_rate')->label('Taux d’encaissement')->helperText('Part prélevée sur chaque paiement reçu. Ex. 2,5 pour 2,5 %.')->suffix('%')->numeric()->minValue(0)->maxValue(20)->required(),
                TextInput::make('collection_min')->label('Minimum d’encaissement')->helperText('Frais prélevés au minimum sur un paiement, même petit.')->suffix('FCFA')->integer()->minValue(0)->required(),
                TextInput::make('withdrawal_rate')->label('Taux de retrait')->helperText('Part prélevée quand l’argent encaissé est retiré vers votre compte Mobile Money.')->suffix('%')->numeric()->minValue(0)->maxValue(20)->required(),
                TextInput::make('withdrawal_fixed')->label('Frais fixe de retrait')->helperText('Montant fixe prélevé à chaque retrait, quel que soit le montant.')->suffix('FCFA')->integer()->minValue(0)->required(),
                TextInput::make('batch_size')->label('Paiements par retrait (k)')->helperText('Nombre moyen de paiements retirés en une fois : le frais fixe de retrait est partagé entre eux.')->integer()->minValue(1)->required(),
                TextInput::make('rounding_step')->label('Pas d’arrondi')->helperText('Les prix proposés par l’assistant de prix sont arrondis au multiple supérieur. Ex. 500 : 25 312 devient 25 500.')->suffix('FCFA')->integer()->minValue(1)->required(),
                TextInput::make('small_amount_threshold')->label('Seuil « petit montant »')->helperText('En dessous de ce prix, l’assistant de prix prévient que le frais fixe de retrait pèse lourd.')->suffix('FCFA')->integer()->minValue(0)->required(),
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
