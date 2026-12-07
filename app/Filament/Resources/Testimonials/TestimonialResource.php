<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\Entity;
use App\Models\Testimonial;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** CDC 2.1: client testimonials on each entity's home page, published only with the author's consent (D054). */
class TestimonialResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'témoignage';

    protected static ?string $navigationLabel = 'Témoignages';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('entity_id')->label('Affiché sur')->required()
                ->options(fn (): array => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->orderBy('sort_order')->pluck('name', 'id')->all()),
            Textarea::make('quote')->label('Témoignage')->required()->rows(4)->maxLength(600)
                ->helperText('Les mots du client, sans les embellir. 600 caractères au plus ; deux ou trois phrases se lisent mieux.'),
            TextInput::make('author_name')->label('Nom')->required()->maxLength(120)->placeholder('Awa Koné'),
            TextInput::make('author_role')->label('Fonction et structure (facultatif)')->maxLength(160)->placeholder('Gérante, Boutique Awa'),
            FileUpload::make('photo_path')->label('Photo (facultative)')->image()->disk('site')->directory('testimonials')->visibility('public')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048)
                ->imageResizeMode('cover')->imageResizeTargetWidth('256')->imageResizeTargetHeight('256')
                ->helperText('Un visage rend le témoignage crédible. Recadrée en carré. Sans photo : les initiales.'),
            Select::make('rating')->label('Note (facultative)')->options([5 => '5 sur 5', 4 => '4 sur 5', 3 => '3 sur 5'])
                ->helperText('Seulement si le client l’a donnée lui-même.'),
            TextInput::make('sort_order')->label('Ordre')->integer()->minValue(0)->default(0),
            Checkbox::make('display_consent')->label('Accord écrit du client pour publier son nom, ses mots et sa photo')->live(),
            Toggle::make('is_published')->label('Publié')
                ->visible(fn (?Testimonial $record): bool => $record === null ? self::user()->can('portfolio.publish') : self::user()->can('publish', $record))
                ->rules([
                    fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        if ($value && ! $get('display_consent')) {
                            $fail('Cochez l’accord du client avant de publier ce témoignage.');
                        }
                    },
                ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                ImageColumn::make('photo_path')->label('')->disk('site')->circular()->imageHeight(36),
                TextColumn::make('author_name')->label('Client')->searchable()->weight('bold')
                    ->description(fn (Testimonial $record): ?string => $record->author_role),
                TextColumn::make('quote')->label('Témoignage')->limit(70)->wrap(),
                TextColumn::make('entity.name')->label('Affiché sur'),
                TextColumn::make('status')->label('Statut')->badge()
                    ->state(fn (Testimonial $record): string => match (true) {
                        ! $record->display_consent => 'Accord manquant',
                        $record->is_published => 'Publié',
                        default => 'Brouillon',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Publié' => 'success',
                        'Accord manquant' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                EditAction::make()->mutateDataUsing(function (array $data, Testimonial $record): array {
                    abort_unless(self::user()->canAccessEntity((int) $data['entity_id']), 403);
                    if (! self::user()->can('publish', $record)) {
                        $data['is_published'] = $record->is_published;
                    }

                    return $data;
                }),
                DeleteAction::make(),
            ]);
    }

    /** @return Builder<Testimonial> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Testimonial::query()->with('entity')->when($ids !== null, fn (Builder $query) => $query->whereIn('entity_id', $ids));
    }

    public static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ManageTestimonials::route('/')];
    }
}
