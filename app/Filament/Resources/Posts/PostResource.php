<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Components\SeoSection;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Entity;
use App\Models\Post;
use App\Models\User;
use App\Support\ImageConversions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use UnitEnum;

/** CDC 5: the « Conseils » articles of each entity, within the staff member's entities. */
class PostResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'article';

    protected static ?string $navigationLabel = 'Conseils (blog)';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Article')->columns(2)->schema([
                Select::make('entity_id')->label('Entité')->required()->live()
                    ->options(fn () => Entity::query()->accessibleBy(self::user())->pluck('name', 'id')),
                TextInput::make('title')->label('Titre')->required()->maxLength(120)->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set, string $operation): void {
                        if ($operation === 'create' && blank($get('slug'))) {
                            $set('slug', Str::limit(Str::slug((string) $state), 80, ''));
                        }
                    }),
                TextInput::make('slug')->label('Adresse')->required()->regex('/^[a-z0-9-]+$/')->maxLength(80)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get) => $rule->where('entity_id', $get('entity_id')))
                    ->helperText('Lettres minuscules, chiffres et tirets : /creative/conseils/adresse.'),
                Textarea::make('excerpt')->label('Chapô')->rows(2)->maxLength(300)->columnSpanFull()
                    ->helperText('Une ou deux phrases sous le titre et dans les listes. Vide : le début du texte.'),
                MarkdownEditor::make('body')->label('Texte')->required()->maxLength(60000)->columnSpanFull()
                    ->toolbarButtons([['bold', 'italic', 'link'], ['heading', 'blockquote', 'bulletList', 'orderedList'], ['undo', 'redo']])
                    ->helperText('Des intertitres courts aident la lecture et le référencement.'),
            ]),
            Section::make('Image de couverture')->columns(2)->schema([
                FileUpload::make('cover_upload')->label(fn (?Post $record): string => $record?->cover_path ? 'Remplacer l’image' : 'Image')
                    ->image()->disk('local')->directory('post-uploads')->visibility('private')->maxSize(10240)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->dehydrated(true)
                    ->helperText('Format paysage conseillé (16/9). Convertie automatiquement en plusieurs tailles légères.'),
                TextInput::make('cover_alt')->label('Description de l’image (obligatoire)')->maxLength(200)
                    ->required(fn (Get $get, ?Post $record): bool => filled($get('cover_upload')) || filled($record?->cover_path))
                    ->helperText('Ce que montre l’image, pour les personnes malvoyantes et les moteurs de recherche.'),
            ]),
            Section::make('Articles liés')->schema([
                Select::make('related_post_ids')->label('À lire aussi')->multiple()->maxItems(3)
                    ->options(fn (Get $get, ?Post $record): array => Post::query()->where('entity_id', $get('entity_id'))
                        ->when($record, fn (Builder $q) => $q->whereKeyNot($record->id))->orderByDesc('id')->limit(200)->pluck('title', 'id')->all())
                    ->helperText('Vide : les derniers articles de l’entité.'),
            ]),
            Section::make('Publication')->columns(2)->schema([
                Toggle::make('is_published')->label('Publié')->disabled(fn (): bool => ! self::user()->can('posts.publish')),
                DateTimePicker::make('published_at')->label('Date de publication')->seconds(false)
                    ->helperText('Vide : maintenant. Une date future programme la publication.'),
            ]),
            SeoSection::make('titre de l’article et nom de l’entité', 'chapô ou début du texte'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')->label('Article')->searchable()->weight('bold')->wrap(),
                TextColumn::make('entity.name')->label('Entité'),
                IconColumn::make('is_published')->label('Publié')->boolean(),
                TextColumn::make('published_at')->label('Publication')->dateTime('d/m/Y H:i')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('entity_id')->label('Entité')->options(fn () => Entity::query()->accessibleBy(self::user())->pluck('name', 'id')),
            ])
            ->recordActions([
                Action::make('open')->label('Voir')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->visible(fn (Post $record): bool => $record->is_published && $record->published_at?->isPast() === true)
                    ->url(fn (Post $record): string => $record->publicUrl(), shouldOpenInNewTab: true),
                EditAction::make(),
            ]);
    }

    /**
     * Turns an uploaded cover into the WebP set and fills the cover columns; the previous set is deleted.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepare(array $data, ?Post $record = null): array
    {
        $upload = $data['cover_upload'] ?? null;
        unset($data['cover_upload']);
        if (is_array($upload)) {
            $upload = reset($upload) ?: null;
        }
        if (is_string($upload) && $upload !== '') {
            try {
                $cover = ImageConversions::store($upload, 'posts');
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(['data.cover_upload' => $e->getMessage()]);
            }
            $record?->forgetCover();
            $data['cover_path'] = $cover['path'];
            $data['cover_sizes'] = $cover['sizes'];
            $data['cover_width'] = $cover['width'];
            $data['cover_height'] = $cover['height'];
            $data['cover_placeholder'] = $cover['placeholder'];
        }
        if (($data['is_published'] ?? false) && blank($data['published_at'] ?? null)) {
            $data['published_at'] = now();
        }

        return $data;
    }

    /** @return Builder<Post> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Post::query()->with('entity')->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}
