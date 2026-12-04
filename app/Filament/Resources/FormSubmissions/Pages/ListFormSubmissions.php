<?php

namespace App\Filament\Resources\FormSubmissions\Pages;

use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use App\Models\User;
use App\Support\DynamicFields;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListFormSubmissions extends ListRecords
{
    protected static string $resource = FormSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Exporter (CSV)')->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(fn (): bool => $this->staff()->can('forms.export'))
                ->action(fn (): StreamedResponse => $this->exportCsv()),
        ];
    }

    private function exportCsv(): StreamedResponse
    {
        abort_unless($this->staff()->can('forms.export'), 403);
        $query = FormSubmissionResource::getEloquentQuery()->with('entity')->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['date', 'entite', 'formulaire', 'statut', 'email', 'reponses', 'page', 'appareil'], ';');
            $query->chunk(500, function ($submissions) use ($out): void {
                /** @var FormSubmission $s */
                foreach ($submissions as $s) {
                    $answers = $s->form->fields->map(fn ($f): string => $f->label.' : '.DynamicFields::display($f, $s->answer($f->name)))->implode(' | ');
                    fputcsv($out, [
                        $s->created_at?->format('Y-m-d H:i'), $s->entity->name, $s->form->name, $s->status->label(),
                        $s->email, $this->safe($answers), $s->source_path, $s->device,
                    ], ';');
                }
            });
            fclose($out);
        }, 'demandes-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralises spreadsheet formulas typed by visitors (CSV injection). */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    private function staff(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }
}
