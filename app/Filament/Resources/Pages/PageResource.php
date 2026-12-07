<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Components\SeoSection;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Entity;
use App\Models\Page;
use App\Models\User;
use App\Support\ReservedSlugs;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/** CDC 6: pages built from blocks (landing pages, offers, events), with preview, scheduled publication and versions (D056). */
class PageResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'page';

    protected static ?string $navigationLabel = 'Pages';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page')->columns(3)->schema([
                Select::make('entity_id')->label('Site')->required()->live()
                    ->options(fn (): array => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->orderBy('sort_order')->pluck('name', 'id')->all()),
                TextInput::make('title')->label('Titre de la page')->required()->maxLength(120),
                TextInput::make('slug')->label('Adresse')->required()->maxLength(80)->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
                    ->notIn([...Page::RESERVED_SLUGS, ...ReservedSlugs::ALL])
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get) => $rule->where('entity_id', $get('entity_id')))
                    ->helperText('Lettres minuscules, chiffres et tirets : /creative/adresse.'),
            ]),
            PageBlocks::make(self::user()),
            Section::make('Publication')->columns(2)->schema([
                Toggle::make('is_published')->label('Publiée')
                    ->visible(fn (?Page $record): bool => $record === null ? self::user()->can('settings.publish') : self::user()->can('publish', $record)),
                DateTimePicker::make('publish_at')->label('Mise en ligne programmée (facultative)')->seconds(false)
                    ->helperText('Publiée et datée : la page n’apparaît qu’à cette date.'),
            ]),
            SeoSection::make('titre de la page et nom de l’entité', 'début du premier texte de la page'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Page')->searchable()->weight('bold')
                    ->description(fn (Page $record): string => '/'.$record->entity->slug.'/'.$record->slug),
                TextColumn::make('entity.name')->label('Site'),
                TextColumn::make('status')->label('Statut')->badge()
                    ->state(fn (Page $record): string => match (true) {
                        $record->isLive() => 'En ligne',
                        $record->is_published => 'Programmée',
                        default => 'Brouillon',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'En ligne' => 'success',
                        'Programmée' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('updated_at')->label('Modifiée')->since(),
            ])
            ->recordActions([
                Action::make('open')->label('Voir')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->visible(fn (Page $record): bool => $record->isLive())
                    ->url(fn (Page $record): string => $record->publicUrl(), shouldOpenInNewTab: true),
                EditAction::make(),
            ]);
    }

    /**
     * Keeps a page in the staff member's entities and its publication in the hands of those allowed to publish.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepare(array $data, ?Page $record = null): array
    {
        abort_unless(self::user()->canAccessEntity((int) $data['entity_id']), 403);
        $canPublish = $record === null ? self::user()->can('settings.publish') : self::user()->can('publish', $record);
        if (! $canPublish) {
            $data['is_published'] = $record->is_published ?? false;
            $data['publish_at'] = $record?->publish_at;
        }
        $data['blocks'] = array_values(array_filter((array) ($data['blocks'] ?? []), fn (mixed $block): bool => is_array($block)
            && in_array($block['type'] ?? null, PageBlocks::TYPES, true)));

        return $data;
    }

    /** @return Builder<Page> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Page::query()->with('entity')->when($ids !== null, fn (Builder $query) => $query->whereIn('entity_id', $ids));
    }

    public static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
