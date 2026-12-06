<?php

namespace App\Filament\Resources\PartnerProfiles;

use App\Actions\Partners\ApprovePartner;
use App\Actions\Partners\SuspendPartner;
use App\Enums\PartnerKind;
use App\Enums\PartnerStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\PartnerProfiles\Pages\ManagePartnerProfiles;
use App\Models\PartnerProfile;
use App\Models\ReferralCode;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use UnitEnum;

/** CDC 11.3: partner profiles — requests to approve, partners to follow or suspend. */
class PartnerProfileResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = PartnerProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Parrainage';

    protected static ?string $modelLabel = 'partenaire';

    protected static ?string $pluralModelLabel = 'partenaires';

    protected static ?string $navigationLabel = 'Partenaires';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $count = PartnerProfile::query()->where('status', PartnerStatus::Pending->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')->label('Compte')->required()->searchable()
                ->getSearchResultsUsing(fn (string $search): array => User::query()
                    ->where(fn (Builder $q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))
                    ->whereDoesntHave('partnerProfile')->limit(20)->get()
                    ->mapWithKeys(fn (User $user): array => [$user->id => $user->name.' — '.$user->email])->all())
                ->getOptionLabelUsing(fn (mixed $value): ?string => User::query()->find($value)?->email)
                ->rules(fn (?PartnerProfile $record): array => [Rule::unique('partner_profiles', 'user_id')->ignore($record?->id)])
                ->disabledOn('edit')
                ->helperText('La personne doit d’abord avoir un compte client.'),
            TextInput::make('organization')->label('Structure ou page')->required()->maxLength(120),
            Select::make('kind')->label('Type')->options(PartnerKind::options())->required()->default(PartnerKind::Agency->value),
            TextInput::make('website')->label('Site ou page')->url()->maxLength(255),
            Textarea::make('message')->label('Message de la demande')->rows(3)->maxLength(1000),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('organization')->label('Structure')->searchable()->weight('bold')
                    ->description(fn (PartnerProfile $record): string => $record->user->name.' · '.$record->user->email),
                TextColumn::make('kind')->label('Type')->formatStateUsing(fn (PartnerKind $state): string => $state->label()),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (PartnerStatus $state): string => $state->label())
                    ->color(fn (PartnerStatus $state): string => match ($state) {
                        PartnerStatus::Pending => 'warning',
                        PartnerStatus::Active => 'success',
                        PartnerStatus::Suspended => 'gray',
                    }),
                TextColumn::make('validated')->label('Parrainages validés')->state(fn (PartnerProfile $record): int => $record->validatedReferrals()),
                TextColumn::make('tier')->label('Palier')->state(fn (PartnerProfile $record): ?string => $record->tier()?->name)->placeholder('—'),
                TextColumn::make('created_at')->label('Demande le')->date('d/m/Y'),
            ])
            ->filters([SelectFilter::make('status')->label('Statut')->options(PartnerStatus::options())])
            ->recordActions([
                Action::make('approve')->label(fn (PartnerProfile $record): string => $record->isActive() ? 'Changer le code' : 'Valider')
                    ->icon(Heroicon::OutlinedCheck)->color('success')
                    ->authorize('update')
                    ->schema([
                        TextInput::make('code')->label('Code partenaire')->maxLength(20)->regex('/^[A-Za-z0-9-]+$/')
                            ->default(fn (PartnerProfile $record): ?string => ReferralCode::query()->where('user_id', $record->user_id)->value('code'))
                            ->helperText('Par exemple le nom de l’école. Vide : un code est créé. Les liens déjà partagés avec un ancien code ne fonctionnent plus.'),
                    ])
                    ->modalDescription('Le partenaire reçoit un email et retrouve son espace dans son compte client.')
                    ->action(function (PartnerProfile $record, array $data): void {
                        app(ApprovePartner::class)($record, self::user(), $data['code'] ?? null);
                    }),
                Action::make('suspend')->label('Suspendre')->icon(Heroicon::OutlinedPause)->color('danger')
                    ->visible(fn (PartnerProfile $record): bool => $record->isActive())
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription('L’espace partenaire se ferme ; le compte client, son crédit et ses filleuls restent.')
                    ->action(fn (PartnerProfile $record) => app(SuspendPartner::class)($record)),
                EditAction::make(),
            ]);
    }

    /** @return Builder<PartnerProfile> */
    public static function getEloquentQuery(): Builder
    {
        return PartnerProfile::query()->with('user');
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ManagePartnerProfiles::route('/')];
    }
}
