<?php

namespace App\Filament\Resources\DigitalProducts\RelationManagers;

use App\Enums\LicenseStatus;
use App\Models\DigitalProduct;
use App\Models\ProductLicense;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

/** Who holds the product; access codes for partners, prizes or offline sales (CDC 9.3). */
class LicensesRelationManager extends RelationManager
{
    protected static string $relationship = 'licenses';

    protected static ?string $title = 'Clients et codes d’accès';

    protected static ?string $modelLabel = 'licence';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        /** @var DigitalProduct $product */
        $product = $this->getOwnerRecord();

        return $table->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('holder', 'invoice'))
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->copyable()->fontFamily('mono'),
                TextColumn::make('holder.name')->label('Client')->placeholder('Pas encore utilisé')
                    ->description(fn (ProductLicense $record): ?string => $record->holder?->email),
                TextColumn::make('origin')->label('Origine')
                    ->state(fn (ProductLicense $record): string => $record->invoice !== null ? 'Achat ('.$record->invoice->number.')' : ($record->note ? 'Code : '.$record->note : 'Code')),
                TextColumn::make('status')->label('État')->badge()->formatStateUsing(fn (LicenseStatus $state): string => $state->label())
                    ->color(fn (LicenseStatus $state): string => match ($state) {
                        LicenseStatus::Active => 'success',
                        LicenseStatus::Pending => 'warning',
                        LicenseStatus::Revoked => 'danger',
                    }),
                TextColumn::make('download_count')->label('Téléchargements'),
            ])
            ->filters([
                SelectFilter::make('status')->label('État')->options(collect(LicenseStatus::cases())->mapWithKeys(fn (LicenseStatus $s) => [$s->value => $s->label()])),
            ])
            ->headerActions([
                Action::make('codes')->label('Créer des codes d’accès')->icon(Heroicon::OutlinedTicket)
                    ->visible(fn (): bool => Gate::allows('update', $product))
                    ->modalDescription('Chaque code donne le produit une fois, sans paiement, à la personne qui le saisit dans son espace.')
                    ->schema([
                        TextInput::make('count')->label('Nombre de codes')->integer()->minValue(1)->maxValue(200)->default(1)->required(),
                        TextInput::make('note')->label('Pour qui (repère interne)')->maxLength(120)->placeholder('Partenaire, concours, vente sur place…'),
                    ])
                    ->action(function (array $data) use ($product): void {
                        $codes = collect(range(1, (int) $data['count']))->map(fn (): string => ProductLicense::query()->create([
                            'digital_product_id' => $product->id,
                            'code' => ProductLicense::newCode(),
                            'status' => LicenseStatus::Pending,
                            'note' => $data['note'] ?? null,
                        ])->code);
                        Notification::make()->title($codes->count().' code(s) créé(s)')->success()->persistent()
                            ->body(new HtmlString('<span style="font-family:monospace">'.e($codes->join(', ')).'</span>'))->send();
                    }),
            ])
            ->recordActions([
                Action::make('revoke')->label('Révoquer')->icon(Heroicon::OutlinedNoSymbol)->color('danger')
                    ->visible(fn (ProductLicense $record): bool => $record->status !== LicenseStatus::Revoked && Gate::allows('update', $record))
                    ->requiresConfirmation()->modalDescription('Le client perd l’accès au fichier et au lien. Un paiement reçu n’est pas remboursé ici.')
                    ->action(fn (ProductLicense $record) => $record->forceFill(['status' => LicenseStatus::Revoked])->save()),
            ]);
    }
}
