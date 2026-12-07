<?php

namespace App\Filament\Resources\Courses;

use App\Filament\Components\CoverSection;
use App\Filament\Components\SeoSection;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Models\Course;
use App\Models\Entity;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/** CDC 9.3: the Academy catalogue. Sessions, participants and certificates are under "Sessions". */
class CourseResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Course::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Academy';

    protected static ?string $modelLabel = 'formation';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Formation')->columns(2)->schema([
                Select::make('entity_id')->label('Entité')->required()
                    ->options(fn () => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->pluck('name', 'id'))
                    ->default(fn () => Entity::query()->where('slug', 'academy')->value('id')),
                TextInput::make('title')->label('Titre')->required()->maxLength(120),
                TextInput::make('slug')->label('Adresse')->required()->regex('/^[a-z0-9-]+$/')->maxLength(80)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get) => $rule->where('entity_id', $get('entity_id')))
                    ->helperText('Lettres minuscules, chiffres et tirets : /academy/formations/adresse.'),
                TextInput::make('tagline')->label('Promesse')->maxLength(200),
                Textarea::make('description')->label('Description')->rows(4)->maxLength(5000)->columnSpanFull(),
                TagsInput::make('outcomes')->label('Ce que le participant saura faire')->placeholder('Ajouter un objectif')->columnSpanFull(),
                TextInput::make('audience')->label('Pour qui')->maxLength(200),
                TextInput::make('duration_label')->label('Durée affichée')->maxLength(60)->placeholder('2 jours'),
                Toggle::make('about_ai')->label('Formation sur l’intelligence artificielle')
                    ->helperText('Ajoute un petit badge « IA » sur sa carte et sa page.'),
            ]),
            Section::make('Prix')->schema([
                TextInput::make('price')->label('Prix par participant (FCFA, tout compris)')->integer()->minValue(0)
                    ->helperText('Vide : « tarif sur demande », pas d’inscription en ligne. 0 : gratuite. Une session peut avoir son propre prix.'),
            ]),
            CoverSection::make('Elle illustre la formation sur sa page et sur sa carte : salle, formateur, participants en action.'),
            Section::make('Publication')->columns(2)->schema([
                Toggle::make('is_published')->label('Publiée')->disabled(fn (): bool => ! self::user()->can('courses.publish')),
                TextInput::make('sort_order')->label('Ordre')->integer()->default(0),
            ]),
            SeoSection::make('titre de la formation et nom de l’entité', 'promesse de la formation'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                TextColumn::make('title')->label('Formation')->searchable(),
                TextColumn::make('entity.name')->label('Entité'),
                TextColumn::make('price')->label('Prix')->formatStateUsing(fn (?int $state) => Money::fcfa($state))->placeholder('Sur demande'),
                TextColumn::make('upcoming_sessions_count')->label('Sessions à venir')->counts('upcomingSessions'),
                IconColumn::make('is_published')->label('Publiée')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    /** @return Builder<Course> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Course::query()->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourses::route('/'),
            'create' => CreateCourse::route('/create'),
            'edit' => EditCourse::route('/{record}/edit'),
        ];
    }
}
