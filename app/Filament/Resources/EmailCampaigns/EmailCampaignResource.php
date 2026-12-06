<?php

namespace App\Filament\Resources\EmailCampaigns;

use App\Actions\Emailing\CampaignAudienceQuery;
use App\Enums\CampaignAudience;
use App\Enums\CampaignStatus;
use App\Enums\RecipientStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\EmailCampaigns\Pages\CreateEmailCampaign;
use App\Filament\Resources\EmailCampaigns\Pages\EditEmailCampaign;
use App\Filament\Resources\EmailCampaigns\Pages\ListEmailCampaigns;
use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\Entity;
use App\Models\MessageTemplate;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use UnitEnum;

/** CDC 13.1: compose, choose recipients, send now, at a date or every N days; follow sends, opens and clicks. */
class EmailCampaignResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = EmailCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Communication';

    protected static ?string $modelLabel = 'campagne email';

    protected static ?string $pluralModelLabel = 'campagnes email';

    protected static ?string $navigationLabel = 'Campagnes email';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Message')->schema([
                Select::make('template')->label('Partir d’un modèle')->dehydrated(false)->live()
                    ->options(fn (): array => MessageTemplate::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->afterStateUpdated(function (mixed $state, Set $set): void {
                        $template = MessageTemplate::query()->find($state);
                        if ($template !== null) {
                            $set('subject', $template->subject);
                            $set('body', $template->body);
                            $set('button_label', $template->button_label);
                            $set('button_url', $template->button_url);
                        }
                    })
                    ->visibleOn('create'),
                TextInput::make('name')->label('Nom interne')->required()->maxLength(120)->placeholder('Nouvelles de décembre'),
                TextInput::make('subject')->label('Objet')->required()->maxLength(190),
                MarkdownEditor::make('body')->label('Texte')->required()->maxLength(20000)
                    ->toolbarButtons([['bold', 'italic', 'link'], ['heading', 'bulletList', 'orderedList'], ['undo', 'redo']])
                    ->helperText('Variables : {{prenom}}, {{nom}}. Pour un mini-sondage, ajoutez un lien vers un formulaire du site.'),
                TextInput::make('button_label')->label('Texte du bouton (facultatif)')->maxLength(60),
                TextInput::make('button_url')->label('Lien du bouton')->url()->maxLength(2048)->requiredWith('button_label'),
            ]),
            Section::make('Destinataires')->columns(2)->schema([
                Select::make('audience')->label('Qui')->options(CampaignAudience::options())->required()->live()->default(CampaignAudience::All->value),
                Select::make('entity_ids')->label('Intéressés par (facultatif)')->multiple()->live()
                    ->options(fn (): array => Entity::query()->where('is_portal', false)->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->helperText('Clients ayant acheté auprès de l’entité ou l’ayant choisie dans leurs préférences.'),
                Select::make('user_ids')->label('Contacts')->multiple()->searchable()->live()->columnSpanFull()
                    ->getSearchResultsUsing(fn (string $search): array => app(CampaignAudienceQuery::class)(CampaignAudience::All)
                        ->where(fn (Builder $q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))
                        ->limit(20)->get()->mapWithKeys(fn (User $user): array => [$user->id => $user->name.' — '.$user->email])->all())
                    ->getOptionLabelsUsing(fn (array $values): array => User::query()->whereIn('id', $values)->pluck('email', 'id')->all())
                    ->required(fn (Get $get): bool => $get('audience') === CampaignAudience::Manual->value)
                    ->visible(fn (Get $get): bool => $get('audience') === CampaignAudience::Manual->value),
                Text::make(fn (Get $get): string => self::reach($get))->columnSpanFull(),
            ]),
            Section::make('Envoi')->columns(2)->schema([
                DateTimePicker::make('scheduled_at')->label('Date d’envoi')->seconds(false)->placeholder('Dès la programmation')
                    ->helperText('Hors heures calmes ; au-delà du quota du jour, la suite part les jours suivants.'),
                TextInput::make('repeat_every_days')->label('Répéter tous les (jours)')->integer()->minValue(1)->maxValue(365)->placeholder('Envoi unique')->live(),
                TextInput::make('max_runs')->label('Nombre d’envois au plus')->integer()->minValue(2)->maxValue(100)->placeholder('Jusqu’à l’arrêt')
                    ->visible(fn (Get $get): bool => filled($get('repeat_every_days'))),
                Toggle::make('stop_when_acted')->label('Arrêter pour un contact qui a cliqué ou payé')->default(true)
                    ->visible(fn (Get $get): bool => filled($get('repeat_every_days'))),
            ]),
        ])->columns(1);
    }

    private static function reach(Get $get): string
    {
        $audience = CampaignAudience::tryFrom((string) $get('audience')) ?? CampaignAudience::All;
        $count = app(CampaignAudienceQuery::class)($audience, array_map('intval', (array) $get('entity_ids')), array_map('intval', (array) $get('user_ids')))->count();

        return $count.' contact'.($count > 1 ? 's' : '').' ayant accepté les messages.';
    }

    public static function table(Table $table): Table
    {
        $count = fn (string $column, ?RecipientStatus $status = null) => fn (EmailCampaign $record): int => $record->recipients()
            ->when($status, fn (Builder $q) => $q->where('status', $status?->value))
            ->when($column !== 'status', fn (Builder $q) => $q->whereNotNull($column))->count();

        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label('Campagne')->searchable()->weight('bold')->description(fn (EmailCampaign $record): string => $record->subject),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (CampaignStatus $state): string => $state->label()),
                TextColumn::make('scheduled_at')->label('Envoi')->dateTime('d/m/Y H:i')->placeholder('—')
                    ->description(fn (EmailCampaign $record): ?string => $record->repeat_every_days ? 'tous les '.$record->repeat_every_days.' j · envoi n° '.$record->run : null),
                TextColumn::make('queued')->label('Restant à envoyer')->state($count('status', RecipientStatus::Queued)),
                TextColumn::make('sent')->label('Envoyés')->state($count('status', RecipientStatus::Sent)),
                TextColumn::make('opened')->label('Ouverts')->state($count('opened_at')),
                TextColumn::make('clicked')->label('Clics')->state($count('clicked_at')),
                TextColumn::make('unsubscribed')->label('Désinscriptions')->state($count('unsubscribed_at')),
            ])
            ->recordActions([
                Action::make('preview')->label('Aperçu')->icon(Heroicon::OutlinedDevicePhoneMobile)->color('gray')
                    ->modalSubmitAction(false)->modalCancelActionLabel('Fermer')
                    ->modalContent(fn (EmailCampaign $record): HtmlString => new HtmlString(
                        '<iframe title="Aperçu mobile" sandbox="" style="width:375px;max-width:100%;height:640px;border:1px solid #ddd;border-radius:12px;margin:auto;display:block" srcdoc="'
                        .e((new CampaignMail($record, self::user()))->render()).'"></iframe>'
                    )),
                Action::make('test')->label('Envoi test')->icon(Heroicon::OutlinedPaperAirplane)->color('gray')
                    ->authorize('update')
                    ->action(function (EmailCampaign $record): void {
                        Mail::to(self::user())->send(new CampaignMail($record, self::user()));
                        Notification::make()->title('Email test envoyé à '.self::user()->email)->success()->send();
                    }),
                Action::make('schedule')->label('Programmer')->icon(Heroicon::OutlinedClock)->color('success')
                    ->visible(fn (EmailCampaign $record): bool => $record->status === CampaignStatus::Draft)
                    ->authorize('update')->requiresConfirmation()
                    ->modalDescription(fn (EmailCampaign $record): string => 'Envoi '.($record->scheduled_at?->isFuture() ? 'le '.$record->scheduled_at->format('d/m/Y à H:i') : 'dans les prochaines minutes').'. '.self::reachFor($record))
                    ->action(fn (EmailCampaign $record) => $record->forceFill(['status' => CampaignStatus::Scheduled, 'scheduled_at' => $record->scheduled_at ?? now()])->save()),
                Action::make('cancel')->label('Arrêter')->icon(Heroicon::OutlinedStop)->color('danger')
                    ->visible(fn (EmailCampaign $record): bool => in_array($record->status, [CampaignStatus::Scheduled, CampaignStatus::Sending], true))
                    ->authorize('update')->requiresConfirmation()
                    ->modalDescription('Les emails pas encore partis ne seront pas envoyés, et la répétition s’arrête.')
                    ->action(function (EmailCampaign $record): void {
                        $record->recipients()->where('status', RecipientStatus::Queued->value)->update(['status' => RecipientStatus::Skipped->value, 'skip_reason' => 'Campagne arrêtée']);
                        $record->forceFill(['status' => CampaignStatus::Cancelled])->save();
                    }),
                EditAction::make()->visible(fn (EmailCampaign $record): bool => $record->isEditable()),
            ]);
    }

    private static function reachFor(EmailCampaign $record): string
    {
        $count = app(CampaignAudienceQuery::class)->forCampaign($record)->count();

        return $count.' contact'.($count > 1 ? 's' : '').' aujourd’hui.';
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailCampaigns::route('/'),
            'create' => CreateEmailCampaign::route('/create'),
            'edit' => EditEmailCampaign::route('/{record}/edit'),
        ];
    }
}
