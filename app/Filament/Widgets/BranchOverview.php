<?php

namespace App\Filament\Widgets;

use App\Enums\BriefStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProofStatus;
use App\Enums\SubmissionStatus;
use App\Models\Brief;
use App\Models\FormSubmission;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\Project;
use App\Models\User;
use App\Support\DashboardScope;
use App\Support\Money;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/** CDC 9.1: open requests, revenue and payments still to collect, for the chosen branch. */
class BranchOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected ?string $heading = 'Activité';

    public static function canView(): bool
    {
        $user = self::user();

        return $user->can('forms.view') || $user->can('briefs.view') || $user->can('projects.view') || $user->can('invoices.view');
    }

    protected function getStats(): array
    {
        $user = self::user();
        $scope = DashboardScope::from($this->pageFilters, $user);
        $stats = [];

        if ($user->can('forms.view') || $user->can('briefs.view')) {
            $forms = $user->can('forms.view') ? $scope->scope(FormSubmission::query())->whereIn('status', [SubmissionStatus::New, SubmissionStatus::InProgress])->count() : 0;
            $briefs = $user->can('briefs.view') ? $scope->scope(Brief::query())->where('status', BriefStatus::Submitted)->count() : 0;
            $stats[] = Stat::make('Demandes en cours', (string) ($forms + $briefs))
                ->description($forms.' formulaire(s) · '.$briefs.' brief(s) à valider')->icon('heroicon-o-inbox');
        }

        if ($user->can('projects.view')) {
            $projects = $scope->scope(Project::query())->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
            $stats[] = Stat::make('Projets en cours', (string) ($projects[ProjectStatus::Active->value] ?? 0))
                ->description(($projects[ProjectStatus::OnHold->value] ?? 0).' en pause · '.($projects[ProjectStatus::Delivered->value] ?? 0).' livré(s) au total')
                ->icon('heroicon-o-rectangle-stack');
        }

        if ($user->can('invoices.view')) {
            $paid = $this->payments($scope)->where('verified_at', '>=', $scope->since());
            $previous = $this->payments($scope)->whereBetween('verified_at', [$scope->since()->subDays($scope->days), $scope->since()]);
            $current = (int) $paid->sum('amount');
            $before = (int) $previous->sum('amount');
            $stats[] = Stat::make('Encaissé', Money::fcfa($current))
                ->description($scope->periodLabel().' · '.self::trend($current, $before))
                ->descriptionIcon($current >= $before ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($current >= $before ? 'success' : 'warning');

            $unpaid = $scope->scope(Invoice::query())->where('status', InvoiceStatus::Unpaid)->selectRaw('count(*) as total, coalesce(sum(amount - credit_used), 0) as due')->first();
            $proofs = PaymentProof::query()->where('status', ProofStatus::Pending)->whereHas('invoice', fn (Builder $q) => $scope->scope($q))->count();
            $stats[] = Stat::make('À encaisser', Money::fcfa((int) $unpaid?->getAttribute('due')))
                ->description((int) $unpaid?->getAttribute('total').' facture(s) en attente'.($proofs > 0 ? ' · '.$proofs.' transfert(s) à vérifier' : ''))
                ->color($proofs > 0 ? 'warning' : 'gray')->icon('heroicon-o-clock');
        }

        return $stats;
    }

    /** @return Builder<Payment> */
    private function payments(DashboardScope $scope): Builder
    {
        return Payment::query()->where('status', PaymentStatus::Success)
            ->whereHas('invoice', fn (Builder $q) => $scope->scope($q));
    }

    private static function trend(int $current, int $before): string
    {
        if ($before === 0) {
            return $current > 0 ? 'rien sur la période précédente' : 'aucun paiement';
        }
        $change = (int) round(($current - $before) / $before * 100);

        return ($change >= 0 ? '+' : '').$change.' % par rapport à la période précédente';
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }
}
