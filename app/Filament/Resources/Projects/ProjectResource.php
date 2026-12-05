<?php

namespace App\Filament\Resources\Projects;

use App\Actions\Projects\CompleteStage;
use App\Actions\Projects\DeliverProject;
use App\Actions\Projects\PostProjectComment;
use App\Actions\Projects\RecordProjectDecision;
use App\Actions\Projects\SendStageForValidation;
use App\Enums\DecisionChannel;
use App\Enums\ProjectDecisionType;
use App\Enums\ProjectStageKey;
use App\Enums\ProjectStatus;
use App\Enums\StageStatus;
use App\Enums\TrackingMode;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Models\Entity;
use App\Models\Pack;
use App\Models\Project;
use App\Models\ProjectComment;
use App\Models\ProjectDecision;
use App\Models\ProjectStage;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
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
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/** CDC 9.2 project tracking for the team: assignment, stages sent to the client, decisions history, delivery. */
class ProjectResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Project::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Projets';

    protected static ?string $modelLabel = 'projet';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Projet')->columns(2)->schema([
                Select::make('entity_id')->label('Entité')->required()->live()
                    ->options(fn () => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->pluck('name', 'id')),
                Select::make('user_id')->label('Client')->required()->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => User::query()
                        ->where(fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->limit(20)->get()->mapWithKeys(fn (User $u): array => [$u->id => $u->name.' — '.$u->email])->all())
                    ->getOptionLabelUsing(fn (mixed $value): ?string => User::query()->find($value)?->email),
                TextInput::make('title')->label('Intitulé')->required()->maxLength(160),
                Select::make('pack_id')->label('Pack (facultatif)')
                    ->options(fn (Get $get) => Pack::query()->where('entity_id', $get('entity_id'))->pluck('name', 'id')),
                Select::make('tracking_mode')->label('Mode de suivi')->options(TrackingMode::options())->placeholder('Celui du pack'),
                TextInput::make('revisions_included')->label('Révisions incluses')->integer()->minValue(0)->maxValue(50)->placeholder('Celles du pack'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Projet')->columns(2)->schema([
                TextEntry::make('title')->label('Intitulé'),
                TextEntry::make('client.name')->label('Client'),
                TextEntry::make('status')->label('Statut')->badge()->formatStateUsing(fn (ProjectStatus $state): string => $state->label()),
                TextEntry::make('assignee')->label('Assigné à')->state(fn (Project $record): ?string => $record->assigneeName())->placeholder('Personne'),
                TextEntry::make('pack.name')->label('Pack')->placeholder('—'),
                TextEntry::make('tracking_mode')->label('Mode de suivi')->formatStateUsing(fn (TrackingMode $state): string => $state->label()),
                TextEntry::make('revisions')->label('Révisions')->state(fn (Project $record): string => $record->revisionsUsed().' / '.$record->revisions_included.' incluses'),
                TextEntry::make('due_on')->label('Livraison prévue')->date('d/m/Y')->placeholder('—'),
            ]),
            Section::make('Étapes')->schema([
                TextEntry::make('stages_list')->label('Étapes du projet')->hiddenLabel()->listWithLineBreaks()
                    ->state(fn (Project $record): array => $record->stages->map(
                        fn (ProjectStage $s): string => ($s->position + 1).'. '.$s->label().' — '.$s->status->label()
                            .($s->sent_at ? ' (envoyée le '.$s->sent_at->format('d/m/Y').')' : ''))->all()),
            ]),
            Section::make('Décisions du client')->schema([
                TextEntry::make('decisions_list')->label('Décisions du client')->hiddenLabel()->listWithLineBreaks()->placeholder('Aucune décision pour le moment.')
                    ->state(fn (Project $record): array => $record->decisions->map(
                        fn (ProjectDecision $d): string => $d->created_at->format('d/m/Y H:i').' — '.$d->stage->label().' : '.$d->decision->label()
                            .' ('.$d->channel->label().', '.$d->author_name.')'.($d->comment ? ' « '.$d->comment.' »' : ''))->all()),
            ]),
            Section::make('Messages')->schema([
                TextEntry::make('comments_list')->label('Messages échangés')->hiddenLabel()->listWithLineBreaks()->placeholder('Aucun message.')
                    ->state(fn (Project $record): array => $record->comments->map(
                        fn (ProjectComment $c): string => $c->created_at->format('d/m/Y H:i').' — '.($c->from_team ? ($c->author->name ?? 'Équipe') : 'Client').' : '.$c->body)->all()),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label('N°')->searchable(),
                TextColumn::make('title')->label('Intitulé')->searchable(),
                TextColumn::make('client.name')->label('Client')->searchable(),
                TextColumn::make('current_stage')->label('Étape')
                    ->state(fn (Project $record): string => ($s = $record->currentStage()) ? $s->label().' — '.$s->status->label() : 'Terminé'),
                TextColumn::make('assignee')->label('Assigné à')->state(fn (Project $record): ?string => $record->assigneeName())->placeholder('—'),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (ProjectStatus $state): string => $state->label()),
            ])
            ->filters([SelectFilter::make('status')->label('Statut')->options(ProjectStatus::options())])
            ->recordActions([ViewAction::make()]);
    }

    /** @return array<int, Action> */
    public static function headerActions(): array
    {
        return [
            self::sendStageAction(), self::completeStageAction(), self::recordDecisionAction(), self::linkAction(),
            self::commentAction(), self::assignAction(), self::deliverAction(), self::statusAction(),
        ];
    }

    public static function assignAction(): Action
    {
        return Action::make('assign')->label('Assigner')->icon(Heroicon::OutlinedUserPlus)->color('gray')
            ->visible(fn (Project $record): bool => self::user()->can('update', $record))
            ->fillForm(fn (Project $record): array => ['designer_id' => $record->designer_id, 'designer_name' => $record->designer_name, 'due_on' => $record->due_on])
            ->schema([
                Select::make('designer_id')->label('Membre de l’équipe')->searchable()->placeholder('Aucun compte')
                    ->options(fn (Project $record): array => User::query()->whereHas('roles', fn (Builder $q) => $q->where('is_team', true))->get()
                        ->filter(fn (User $u): bool => $u->canAccessEntity($record->entity_id))->pluck('name', 'id')->all()),
                TextInput::make('designer_name')->label('Ou nom libre (collaborateur sans compte)')->maxLength(120),
                DatePicker::make('due_on')->label('Livraison prévue')->native(false)->displayFormat('d/m/Y'),
            ])
            ->action(function (Project $record, array $data): void {
                $record->forceFill([
                    'designer_id' => $data['designer_id'] ?: null,
                    'designer_name' => $data['designer_id'] ? null : ($data['designer_name'] ?: null),
                    'due_on' => $data['due_on'] ?: null,
                ])->save();
                Notification::make()->success()->title('Projet assigné.')->send();
            });
    }

    public static function sendStageAction(): Action
    {
        return Action::make('send_stage')->label('Envoyer au client')->icon(Heroicon::OutlinedPaperAirplane)
            ->visible(fn (Project $record): bool => self::user()->can('work', $record) && self::sendable($record))
            ->modalHeading(fn (Project $record): string => 'Envoyer « '.$record->currentStage()?->label().' » au client')
            ->modalDescription('Le client reçoit un lien sécurisé pour valider ou demander une modification, sans se connecter.')
            ->schema(fn (Project $record): array => [
                FileUpload::make('preview')->label('Aperçu (image)')->image()->disk('local')->directory('project-uploads')->visibility('private')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(10240)
                    ->helperText('Converti en WebP, 1 600 px, moins de 300 Ko.')
                    ->visible($record->tracking_mode === TrackingMode::LightPreview),
                TextInput::make('external_url')->label('Lien de partage')->url()->maxLength(2048)
                    ->required($record->tracking_mode === TrackingMode::ExternalLink),
                Textarea::make('note')->label('Message au client')->rows(3)->maxLength(3000),
            ])
            ->action(fn (Project $record, array $data) => self::run(function () use ($record, $data): void {
                $stage = $record->currentStage();
                if ($stage === null) {
                    return;
                }
                if (empty($data['preview']) && empty($data['external_url']) && $record->tracking_mode !== TrackingMode::Offline) {
                    throw ValidationException::withMessages(['preview' => 'Ajoutez un aperçu ou un lien.']);
                }
                app(SendStageForValidation::class)($stage, $data['preview'] ?? null, $data['external_url'] ?? null, $data['note'] ?? null);
            }, 'Étape envoyée au client.'));
    }

    public static function completeStageAction(): Action
    {
        return Action::make('complete_stage')
            ->label(fn (Project $record): string => $record->currentStage()?->stage === ProjectStageKey::BriefValidated ? 'Valider le brief' : 'Terminer l’étape')
            ->icon(Heroicon::OutlinedCheck)
            ->color(fn (Project $record): string => $record->currentStage()?->stage === ProjectStageKey::BriefValidated ? 'primary' : 'gray')
            ->requiresConfirmation()
            ->modalDescription('L’étape suivante démarre.')
            ->visible(function (Project $record): bool {
                $stage = $record->currentStage();

                return $stage !== null && $stage->status === StageStatus::InProgress
                    && $stage->stage !== ProjectStageKey::Delivery && self::user()->can('work', $record);
            })
            ->action(function (Project $record): void {
                if ($stage = $record->currentStage()) {
                    app(CompleteStage::class)($stage);
                    Notification::make()->success()->title('Étape terminée.')->send();
                }
            });
    }

    public static function recordDecisionAction(): Action
    {
        return Action::make('record_decision')->label('Enregistrer la réponse du client')->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('gray')
            ->visible(fn (Project $record): bool => self::user()->can('recordDecision', $record) && self::sendable($record))
            ->modalDescription('Réponse reçue sur WhatsApp ou par email : elle rejoint l’historique avec son canal.')
            ->schema([
                Select::make('decision')->label('Réponse')->options(ProjectDecisionType::options())->required(),
                Select::make('channel')->label('Canal')->options(DecisionChannel::manualOptions())->required()->default(DecisionChannel::WhatsApp->value),
                Textarea::make('comment')->label('Commentaire du client')->rows(3)->maxLength(3000),
            ])
            ->action(fn (Project $record, array $data) => self::run(function () use ($record, $data): void {
                $stage = $record->currentStage();
                if ($stage !== null) {
                    app(RecordProjectDecision::class)($stage, ProjectDecisionType::from($data['decision']), DecisionChannel::from($data['channel']),
                        $data['comment'] ?? null, $record->client->name, $record->client, self::user());
                }
            }, 'Réponse enregistrée.'));
    }

    public static function linkAction(): Action
    {
        return Action::make('validation_link')->label('Lien de validation')->icon(Heroicon::OutlinedLink)->color('gray')
            ->visible(fn (Project $record): bool => self::user()->can('work', $record) && $record->currentStage()?->isAwaitingClient() === true)
            ->modalSubmitAction(false)->modalCancelActionLabel('Fermer')
            ->modalContent(function (Project $record): HtmlString {
                $stage = $record->currentStage();
                $url = $stage?->validationUrl() ?? '';
                $text = rawurlencode('Bonjour, voici l’étape « '.$stage?->label().' » de votre projet '.$record->number.' à valider : '.$url);
                $phone = preg_replace('/\D/', '', (string) $record->client->phone);
                $whatsapp = 'https://wa.me/'.$phone.'?text='.$text;

                return new HtmlString('<p style="word-break:break-all">'.e($url).'</p><p style="margin-top:1rem"><a href="'.e($whatsapp).'" target="_blank" rel="noopener noreferrer" style="font-weight:600;text-decoration:underline">Envoyer par WhatsApp</a></p>');
            });
    }

    public static function commentAction(): Action
    {
        return Action::make('comment')->label('Écrire au client')->icon(Heroicon::OutlinedEnvelope)->color('gray')
            ->visible(fn (Project $record): bool => self::user()->can('comment', $record))
            ->schema([Textarea::make('body')->label('Message')->required()->rows(4)->maxLength(3000)])
            ->action(function (Project $record, array $data): void {
                app(PostProjectComment::class)($record, self::user(), $data['body'], fromTeam: true);
                Notification::make()->success()->title('Message envoyé.')->send();
            });
    }

    public static function deliverAction(): Action
    {
        return Action::make('deliver')->label('Livrer')->icon(Heroicon::OutlinedArchiveBoxArrowDown)
            ->visible(fn (Project $record): bool => self::user()->can('update', $record) && $record->currentStage()?->stage === ProjectStageKey::Delivery)
            ->modalDescription('Le client télécharge les fichiers dès que le solde est réglé.')
            ->schema([
                FileUpload::make('file')->label('Fichier final (zip ou PDF)')->disk('local')->directory('project-uploads')->visibility('private')
                    ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed', 'application/pdf'])->maxSize(51200),
                TextInput::make('url')->label('Ou lien de téléchargement externe')->url()->maxLength(2048),
            ])
            ->action(fn (Project $record, array $data) => self::run(
                fn () => app(DeliverProject::class)($record, $data['file'] ?? null, $data['url'] ?? null), 'Projet livré.'));
    }

    public static function statusAction(): Action
    {
        return Action::make('status')->label('Statut')->icon(Heroicon::OutlinedAdjustmentsHorizontal)->color('gray')
            ->visible(fn (Project $record): bool => self::user()->can('update', $record))
            ->fillForm(fn (Project $record): array => ['status' => $record->status->value])
            ->schema([Select::make('status')->label('Statut')->options(ProjectStatus::options())->required()])
            ->action(fn (Project $record, array $data) => $record->forceFill(['status' => ProjectStatus::from($data['status'])])->save());
    }

    private static function sendable(Project $record): bool
    {
        $stage = $record->currentStage();

        // Nothing to show the client while the brief is being checked, nor at delivery (its own action).
        return $stage !== null && ! in_array($stage->stage, [ProjectStageKey::BriefValidated, ProjectStageKey::Delivery], true)
            && in_array($stage->status, [StageStatus::InProgress, StageStatus::ChangesRequested, StageStatus::AwaitingClient], true);
    }

    private static function run(callable $action, string $success): void
    {
        try {
            $action();
            Notification::make()->success()->title($success)->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title((string) (collect($e->errors())->flatten()->first() ?? 'Action impossible.'))->send();
        }
    }

    /** @return Builder<Project> */
    public static function getEloquentQuery(): Builder
    {
        return Project::query()->with('client', 'designer', 'stages', 'pack')->visibleTo(self::user());
    }

    public static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'create' => CreateProject::route('/create'),
            'view' => ViewProject::route('/{record}'),
        ];
    }
}
