<?php

namespace App\Filament\Resources\PushMessages;

use App\Contracts\PushSender;
use App\Enums\CampaignStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\PushMessages\Pages\CreatePushMessage;
use App\Filament\Resources\PushMessages\Pages\EditPushMessage;
use App\Filament\Resources\PushMessages\Pages\ListPushMessages;
use App\Models\Entity;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** CDC 13.2: write a notification, choose its topic, schedule it, see how many devices received it. */
class PushMessageResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = PushMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Communication';

    protected static ?string $modelLabel = 'notification';

    protected static ?string $pluralModelLabel = 'notifications';

    protected static ?string $navigationLabel = 'Notifications';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Notification')->schema([
                TextInput::make('title')->label('Titre')->required()->maxLength(80)->placeholder('Nouvelle session de formation'),
                Textarea::make('body')->label('Texte')->required()->maxLength(200)->rows(3)
                    ->helperText('Court : une ou deux phrases s’affichent sur le téléphone.'),
                TextInput::make('url')->label('Page ouverte au toucher')->url()->maxLength(2048)->placeholder(url('/')),
            ]),
            Section::make('Destinataires')->columns(2)->schema([
                Select::make('topic')->label('Sujet')->options(PushSubscription::topicOptions())->required()->live()
                    ->helperText('Seuls les appareils abonnés à ce sujet la reçoivent.'),
                Select::make('entity_id')->label('En priorité pour les plus actifs sur')->placeholder('Personne en priorité')
                    ->options(fn (): array => Entity::query()->where('is_portal', false)->orderBy('sort_order')->pluck('name', 'id')->all()),
                Text::make(fn (Get $get): string => self::reach((string) $get('topic')))->columnSpanFull(),
            ]),
            Section::make('Envoi')->schema([
                DateTimePicker::make('scheduled_at')->label('Date d’envoi')->seconds(false)->placeholder('Dès la programmation'),
            ]),
        ])->columns(1);
    }

    private static function reach(string $topic): string
    {
        $count = $topic === '' ? 0 : PushSubscription::query()->forTopic($topic)->count();

        return $count.' appareil'.($count > 1 ? 's' : '').' abonné'.($count > 1 ? 's' : '').' à ce sujet.';
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')->label('Notification')->searchable()->weight('bold')->description(fn (PushMessage $record): string => $record->body)->wrap(),
                TextColumn::make('topic')->label('Sujet')->formatStateUsing(fn (string $state): string => PushSubscription::topicOptions()[$state] ?? $state),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (CampaignStatus $state): string => $state->label()),
                TextColumn::make('scheduled_at')->label('Envoi')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextColumn::make('sent_count')->label('Reçues'),
                TextColumn::make('failed_count')->label('Échecs'),
                TextColumn::make('expired_count')->label('Appareils retirés')->tooltip('Appareils qui n’acceptent plus les notifications : ils sont retirés de la liste.'),
            ])
            ->recordActions([
                Action::make('test')->label('Essai sur mes appareils')->icon(Heroicon::OutlinedDevicePhoneMobile)->color('gray')
                    ->authorize('update')
                    ->action(function (PushMessage $record): void {
                        $subscriptions = PushSubscription::query()->where('user_id', self::user()->id)->get();
                        if ($subscriptions->isEmpty()) {
                            Notification::make()->title('Aucun de vos appareils n’est abonné')->body('Activez les notifications depuis Espace client → Mes préférences, sur le téléphone voulu.')->warning()->send();

                            return;
                        }
                        $report = app(PushSender::class)->send($subscriptions, $record->payload());
                        Notification::make()->title($report['sent'].' appareil(s) ont reçu l’essai')->success()->send();
                    }),
                Action::make('schedule')->label('Programmer')->icon(Heroicon::OutlinedClock)->color('success')
                    ->visible(fn (PushMessage $record): bool => $record->status === CampaignStatus::Draft)
                    ->authorize('update')->requiresConfirmation()
                    ->modalDescription(fn (PushMessage $record): string => 'Envoi '.($record->scheduled_at?->isFuture() ? 'le '.$record->scheduled_at->format('d/m/Y à H:i') : 'dans la minute').'. '.self::reach($record->topic))
                    ->action(fn (PushMessage $record) => $record->forceFill(['status' => CampaignStatus::Scheduled, 'scheduled_at' => $record->scheduled_at ?? now()])->save()),
                Action::make('cancel')->label('Arrêter')->icon(Heroicon::OutlinedStop)->color('danger')
                    ->visible(fn (PushMessage $record): bool => in_array($record->status, [CampaignStatus::Scheduled, CampaignStatus::Sending], true))
                    ->authorize('update')->requiresConfirmation()
                    ->modalDescription('Les appareils pas encore atteints ne la recevront pas.')
                    ->action(fn (PushMessage $record) => $record->forceFill(['status' => CampaignStatus::Cancelled])->save()),
                EditAction::make()->visible(fn (PushMessage $record): bool => $record->isEditable()),
            ]);
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPushMessages::route('/'),
            'create' => CreatePushMessage::route('/create'),
            'edit' => EditPushMessage::route('/{record}/edit'),
        ];
    }
}
