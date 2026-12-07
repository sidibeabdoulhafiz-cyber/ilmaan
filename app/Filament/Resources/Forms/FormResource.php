<?php

namespace App\Filament\Resources\Forms;

use App\Enums\FieldType;
use App\Enums\RequestType;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Forms\Pages\CreateForm;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Filament\Resources\Forms\Pages\ListForms;
use App\Models\Entity;
use App\Models\Form;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** CDC 8.1: forms are defined here, never hard-coded. */
class FormResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Form::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Demandes';

    protected static ?string $modelLabel = 'formulaire';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Formulaire')->columns(2)->schema([
                Select::make('entity_id')->label('Entité')->required()
                    ->options(fn () => Entity::query()->accessibleBy(self::user())->pluck('name', 'id')),
                Select::make('request_type')->label('Type de demande')->helperText('Sert à classer les messages reçus dans « Messages reçus ».')->options(RequestType::options())->required(),
                TextInput::make('name')->label('Titre')->required()->maxLength(120),
                TextInput::make('slug')->label('Adresse')->required()->regex('/^[a-z0-9-]+$/')->maxLength(80),
                Textarea::make('intro')->label('Introduction')->rows(2)->columnSpanFull(),
                TextInput::make('submit_label')->label('Texte du bouton')->maxLength(60)->placeholder('Envoyer'),
                Toggle::make('is_active')->label('Actif')->default(true),
            ]),
            Section::make('Routage et réponses')->columns(2)->schema([
                TagsInput::make('recipients')->label('Destinataires (emails)')->helperText('Chaque adresse reçoit un e-mail à chaque nouvel envoi du formulaire.')->placeholder('Ajouter un email')
                    ->nestedRecursiveRules(['email:rfc'])->helperText('Vide : les administrateurs.'),
                TextInput::make('sla_hours')->label('Délai de réponse visé (heures)')->helperText('Une demande encore « Nouveau » après ce délai est signalée en retard. Vide : pas de délai.')->integer()->minValue(1)->maxValue(720),
                Textarea::make('confirmation_message')->label('Message affiché après l’envoi')->helperText('Vu par le visiteur juste après avoir envoyé le formulaire.')->rows(2)->columnSpanFull(),
                TextInput::make('autoreply_subject')->label('Objet de la réponse automatique')->maxLength(190),
                Textarea::make('autoreply_body')->label('Réponse automatique (vide : aucune)')->helperText('E-mail envoyé automatiquement à la personne qui a rempli le formulaire.')->rows(4)->columnSpanFull(),
            ]),
            Section::make('Champs')->schema([
                Repeater::make('fields')->hiddenLabel()->relationship()->orderColumn('sort_order')
                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)->collapsible()
                    ->schema(self::fieldSchema())->columns(2),
            ]),
        ]);
    }

    /** @return array<int, mixed> Shared by brief questions. */
    public static function fieldSchema(): array
    {
        return [
            TextInput::make('label')->label('Question / libellé')->required()->maxLength(190),
            Select::make('type')->label('Type')->options(FieldType::options())->required()->live(),
            TextInput::make('name')->label('Identifiant')->required()->regex('/^[a-z0-9_]+$/')->maxLength(60)
                ->helperText('Lettres minuscules, chiffres et _ (ex. company_name).'),
            Toggle::make('is_required')->label('Obligatoire')->inline(false),
            TextInput::make('help')->label('Aide')->helperText('Petite phrase affichée sous la question pour aider à répondre.')->maxLength(255)->columnSpanFull(),
            TagsInput::make('options')->label('Choix possibles')->helperText('Saisissez chaque choix puis appuyez sur Entrée.')->columnSpanFull()
                ->visible(fn (Get $get): bool => FieldType::tryFrom((string) $get('type'))?->hasOptions() ?? false),
            Repeater::make('conditions')->label('Afficher seulement si…')->columnSpanFull()->defaultItems(0)
                ->schema([
                    TextInput::make('field')->label('Identifiant du champ')->required()->regex('/^[a-z0-9_]+$/')->helperText('L’identifiant d’une autre question de ce formulaire (ex. budget).'),
                    TagsInput::make('values')->label('a l’une de ces valeurs')->required()->helperText('Cette question s’affiche seulement si la réponse à l’autre question est l’une de ces valeurs.'),
                ])->columns(2),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Formulaire')->searchable(),
                TextColumn::make('entity.name')->label('Entité'),
                TextColumn::make('request_type')->label('Type')->formatStateUsing(fn (RequestType $state): string => $state->label()),
                TextColumn::make('submissions_count')->counts('submissions')->label('Demandes'),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('open')->label('Voir')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Form $record): string => $record->publicUrl(), shouldOpenInNewTab: true),
            ]);
    }

    /** @return Builder<Form> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Form::query()->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListForms::route('/'),
            'create' => CreateForm::route('/create'),
            'edit' => EditForm::route('/{record}/edit'),
        ];
    }
}
