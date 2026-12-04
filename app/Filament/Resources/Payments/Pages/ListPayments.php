<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Exporter (CSV)')->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(fn (): bool => $this->staff()->can('payments.export'))
                ->action(fn (): StreamedResponse => $this->exportCsv()),
        ];
    }

    /** Reconciliation export: one line per payment attempt, amounts as decimal strings. */
    private function exportCsv(): StreamedResponse
    {
        abort_unless($this->staff()->can('payments.export'), 403);
        $query = PaymentResource::getEloquentQuery()->with('invoice.client', 'invoice.entity')->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['date', 'facture', 'entite', 'client', 'montant_fcfa', 'debite', 'frais', 'net', 'statut', 'reference', 'verifie_le'], ';');
            $query->chunk(500, function ($payments) use ($out): void {
                /** @var Payment $p */
                foreach ($payments as $p) {
                    fputcsv($out, [
                        $p->created_at?->format('Y-m-d H:i'), $p->invoice->number, $p->invoice->entity->name, $p->invoice->client->email,
                        $p->amount, $p->charged, $p->fee, $p->net_amount, $p->status->value, $p->provider_payment_id,
                        $p->verified_at?->format('Y-m-d H:i'),
                    ], ';');
                }
            });
            fclose($out);
        }, 'paiements-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function staff(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }
}
