<?php

namespace App\Filament\Widgets;

use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\User;
use App\Support\DashboardScope;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * CDC 14 "analyse des retours", without AI until Q32: figures over the satisfaction forms of the period.
 */
class SatisfactionOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Satisfaction des participants';

    public static function canView(): bool
    {
        /** @var User $user */
        $user = Auth::guard('staff')->user();

        return $user->can('courses.view');
    }

    /** @return Builder<Evaluation> */
    public static function evaluations(DashboardScope $scope): Builder
    {
        return Evaluation::query()->where('created_at', '>=', $scope->since())
            ->whereHas('enrollment.session.course', fn (Builder $q) => $scope->scope($q));
    }

    protected function getStats(): array
    {
        $scope = DashboardScope::from($this->pageFilters);
        $answers = self::evaluations($scope)->get(['rating', 'would_recommend']);
        $attended = Enrollment::query()->whereNotNull('attended_at')->where('attended_at', '>=', $scope->since())
            ->whereHas('session.course', fn (Builder $q) => $scope->scope($q))->count();

        if ($answers->isEmpty()) {
            return [Stat::make('Note moyenne', '—')->description('Aucune fiche de satisfaction sur la période')];
        }

        $average = (float) $answers->avg('rating');
        $recommend = $answers->whereNotNull('would_recommend');
        $low = $answers->where('rating', '<=', 2)->count();
        $spread = collect([5, 4, 3, 2, 1])->map(fn (int $note): string => $note.' ★ '.$answers->where('rating', $note)->count())->implode(' · ');

        return [
            Stat::make('Note moyenne', number_format($average, 1, ',', ' ').' / 5')->description($spread)
                ->color($average >= 4 ? 'success' : ($average >= 3 ? 'warning' : 'danger')),
            Stat::make('Recommandent', $recommend->isEmpty() ? '—' : round($recommend->where('would_recommend', true)->count() / $recommend->count() * 100).' %')
                ->description($recommend->count().' réponse(s) à cette question'),
            Stat::make('Fiches reçues', (string) $answers->count())
                ->description($attended > 0 ? min(100, (int) round($answers->count() / $attended * 100)).' % des présents ont répondu' : 'sur la période'),
            Stat::make('Notes basses', (string) $low)->description('1 ou 2 sur 5 : à relire en priorité')
                ->color($low > 0 ? 'danger' : 'gray'),
        ];
    }
}
