<?php

namespace App\Filament\Resources\LegalPages\RelationManagers;

use App\Enums\LegalPageKey;
use App\Filament\Resources\LegalPages\LegalPageResource;
use App\Models\LegalPage;
use App\Models\LegalPageVersion;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\HtmlString;

/** CDC 6.1 version history: drafts are editable; publishing (now or at a set date) freezes a version. */
class VersionsRelationManager extends RelationManager
{
    protected static string $relationship = 'versions';

    protected static ?string $title = 'Versions';

    protected static ?string $modelLabel = 'version';

    /** CDC 6.1 outline of the privacy policy, shown as a writing guide (not as text). */
    private const PRIVACY_OUTLINE = 'Plan conseillé : qui nous sommes ; données collectées (compte, brief, paiements, statistiques de visite) ; '
        .'pourquoi ; durée de conservation ; avec qui elles sont partagées (sans nommer d’outils : « nos prestataires techniques ») ; '
        .'droits de l’utilisateur et contact ; cookies et notifications ; mineurs ; modifications.';

    public function form(Schema $schema): Schema
    {
        /** @var LegalPage $page */
        $page = $this->getOwnerRecord();

        return $schema->components([
            MarkdownEditor::make('body')->label('Texte')->required()->maxLength(100000)->columnSpanFull()
                ->toolbarButtons([['bold', 'italic', 'link'], ['heading'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                ->helperText(new HtmlString(e('Titres de section en « ## ». Faites relire le texte par un juriste avant de le publier.')
                    .($page->key === LegalPageKey::Privacy ? '<br>'.e(self::PRIVACY_OUTLINE) : ''))),
            TextInput::make('change_summary')->label('Ce qui change dans cette version')->maxLength(255)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('number', 'desc')
            ->columns([
                TextColumn::make('number')->label('Version')->prefix('v'),
                TextColumn::make('status')->label('État')->badge()
                    ->state(fn (LegalPageVersion $record): string => match (true) {
                        $record->isPublished() => 'Publiée',
                        $record->published_at !== null => 'Programmée',
                        default => 'Brouillon',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Publiée' => 'success', 'Programmée' => 'info', default => 'gray',
                    }),
                TextColumn::make('published_at')->label('Mise en ligne')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextColumn::make('change_summary')->label('Changements')->limit(60)->placeholder('—'),
                TextColumn::make('author.name')->label('Auteur')->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make()->label('Nouvelle version')
                    ->mutateDataUsing(fn (array $data): array => [
                        ...$data,
                        'number' => $this->page()->nextVersionNumber(),
                        'author_id' => LegalPageResource::user()->id,
                        'published_at' => null,
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('preview')->label('Aperçu')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (LegalPageVersion $record): string => URL::temporarySignedRoute('legal.preview', now()->addMinutes(30), ['version' => $record]), shouldOpenInNewTab: true),
                EditAction::make(),
                Action::make('publish')->label('Publier')->icon(Heroicon::OutlinedCheckBadge)->color('success')
                    ->visible(fn (LegalPageVersion $record): bool => $record->published_at === null
                        && LegalPageResource::user()->can('publish', $this->page()))
                    ->schema([
                        DateTimePicker::make('published_at')->label('Mise en ligne')->required()->default(now())->minDate(now()->subMinute())
                            ->helperText('Maintenant, ou une date à venir pour programmer la publication.'),
                    ])
                    ->modalDescription('Une version publiée ne peut plus être modifiée : les changements suivants passeront par une nouvelle version.')
                    ->action(function (LegalPageVersion $record, array $data): void {
                        $record->update(['published_at' => $data['published_at']]);
                        Notification::make()->title($record->isPublished() ? 'Version publiée' : 'Publication programmée')->success()->send();
                    }),
                Action::make('copy')->label('Repartir de cette version')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')
                    ->visible(fn (): bool => LegalPageResource::user()->can('update', $this->page()))
                    ->action(function (LegalPageVersion $record): void {
                        $this->page()->versions()->create([
                            'number' => $this->page()->nextVersionNumber(),
                            'body' => $record->body,
                            'author_id' => LegalPageResource::user()->id,
                        ]);
                        Notification::make()->title('Brouillon créé à partir de la version '.$record->number)->success()->send();
                    }),
                DeleteAction::make(),
            ]);
    }

    private function page(): LegalPage
    {
        /** @var LegalPage */
        return $this->getOwnerRecord();
    }
}
