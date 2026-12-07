<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Models\PageVersion;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\URL;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return PageResource::prepare($data, $this->page());
    }

    protected function getHeaderActions(): array
    {
        return [
            // CDC 6: preview before publication, through a link valid 30 minutes.
            Action::make('preview')->label('Aperçu')->icon(Heroicon::OutlinedEye)->color('gray')
                ->url(fn (): string => URL::temporarySignedRoute('pages.show', now()->addMinutes(30), ['entitySlug' => $this->page()->entity->slug, 'pageSlug' => $this->page()->slug]), shouldOpenInNewTab: true),
            // CDC 6: blocks are versioned; going back saves the old state as a new version.
            Action::make('versions')->label('Versions')->icon(Heroicon::OutlinedClock)->color('gray')
                ->modalHeading('Revenir à une version précédente')->modalSubmitActionLabel('Rétablir cette version')
                ->schema([
                    Select::make('version_id')->label('Version')->required()
                        ->options(fn (): array => $this->page()->versions()->with('user')->latest('id')->get()
                            ->mapWithKeys(fn (PageVersion $version): array => [$version->id => $version->created_at?->format('d/m/Y H:i')
                                .' · '.($version->user->name ?? 'système').' · « '.str($version->title)->limit(40).' »'])->all()),
                ])
                ->action(function (array $data): void {
                    $version = $this->page()->versions()->findOrFail((int) $data['version_id']);
                    $this->page()->update(['title' => $version->title, 'blocks' => $version->blocks]);
                    $this->fillForm();
                    Notification::make()->success()->title('Version rétablie. Pensez à vérifier l’aperçu.')->send();
                }),
            DeleteAction::make(),
        ];
    }

    private function page(): Page
    {
        $page = $this->getRecord();
        assert($page instanceof Page);

        return $page;
    }
}
