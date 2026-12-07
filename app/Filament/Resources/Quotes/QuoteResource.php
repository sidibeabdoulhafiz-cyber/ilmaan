<?php

namespace App\Filament\Resources\Quotes;

use App\Actions\Billing\IssueBalanceInvoice;
use App\Actions\Billing\SendQuote;
use App\Enums\QuoteStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Quotes\Pages\CreateQuote;
use App\Filament\Resources\Quotes\Pages\EditQuote;
use App\Filament\Resources\Quotes\Pages\ListQuotes;
use App\Models\Entity;
use App\Models\Pack;
use App\Models\Quote;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/** CDC 12: quotes built from lines; the total is always recomputed on the server. */
class QuoteResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Quote::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Facturation';

    protected static ?string $modelLabel = 'devis';

    protected static ?string $pluralModelLabel = 'devis';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Devis')->columns(2)->schema([
                Select::make('entity_id')->label('Entité')->required()->live()
                    ->options(fn () => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->pluck('name', 'id')),
                Select::make('user_id')->label('Client')->required()->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => User::query()
                        ->where(fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->limit(20)->get()->mapWithKeys(fn (User $u): array => [$u->id => $u->name.' — '.$u->email])->all())
                    ->getOptionLabelUsing(fn (mixed $value): ?string => User::query()->find($value)?->email),
                Select::make('pack_id')->label('Pack (facultatif)')
                    ->options(fn (Get $get) => Pack::query()->where('entity_id', $get('entity_id'))->pluck('name', 'id')),
                TextInput::make('deposit_percent')->label('Acompte (%)')->helperText('Part du total facturée dès que le client accepte le devis ; le reste est facturé ensuite.')->integer()->minValue(1)->maxValue(100)->required()->default(50),
                DatePicker::make('valid_until')->label('Valable jusqu’au')->helperText('Après cette date, le client ne peut plus accepter le devis.')->native(false)->displayFormat('d/m/Y'),
                Textarea::make('notes')->label('Notes pour le client')->helperText('Visibles par le client sur le devis : conditions, précisions…')->rows(3)->columnSpanFull(),
            ]),
            Section::make('Lignes')->description('Prix en FCFA, frais inclus. Le total est recalculé à l’enregistrement.')->schema([
                Repeater::make('lines')->label('Lignes du devis')->hiddenLabel()->addActionLabel('Ajouter une ligne')->relationship()->orderColumn('sort_order')->minItems(1)
                    ->schema([
                        TextInput::make('label')->label('Prestation')->required()->maxLength(255)->columnSpan(2),
                        TextInput::make('quantity')->label('Qté')->integer()->minValue(1)->maxValue(1000)->required()->default(1),
                        TextInput::make('unit_price')->label('Prix unitaire')->suffix('FCFA')->integer()->minValue(0)->maxValue(100_000_000)->required(),
                    ])->columns(4),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label('N°')->searchable(),
                TextColumn::make('client.name')->label('Client')->searchable(),
                TextColumn::make('entity.name')->label('Entité'),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn (int $state): string => Money::fcfa($state)),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (QuoteStatus $state): string => $state->label()),
                TextColumn::make('valid_until')->label('Validité')->date('d/m/Y'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')
                    ->options(collect(QuoteStatus::cases())->mapWithKeys(fn (QuoteStatus $s): array => [$s->value => $s->label()])->all()),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('send')->label('Envoyer au client')->icon(Heroicon::OutlinedPaperAirplane)
                    ->requiresConfirmation()
                    ->visible(fn (Quote $record): bool => $record->status === QuoteStatus::Draft && self::user()->can('update', $record))
                    ->action(fn (Quote $record) => self::run(fn () => app(SendQuote::class)($record), 'Devis envoyé.')),
                Action::make('balance')->label('Facturer le solde')->icon(Heroicon::OutlinedBanknotes)
                    ->requiresConfirmation()
                    ->visible(fn (Quote $record): bool => $record->status === QuoteStatus::Accepted && self::user()->can('invoices.create'))
                    ->action(fn (Quote $record) => self::run(fn () => app(IssueBalanceInvoice::class)($record), 'Facture de solde émise.')),
            ]);
    }

    private static function run(callable $action, string $success): void
    {
        try {
            $action();
            Notification::make()->success()->title($success)->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first() ?? 'Action impossible.')->send();
        }
    }

    /** @return Builder<Quote> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Quote::query()->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuotes::route('/'),
            'create' => CreateQuote::route('/create'),
            'edit' => EditQuote::route('/{record}/edit'),
        ];
    }
}
