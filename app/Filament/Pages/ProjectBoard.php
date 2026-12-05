<?php

namespace App\Filament\Pages;

use App\Enums\ProjectStageKey;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/** CDC 9.2 Kanban: active projects grouped by their current stage. */
class ProjectBoard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static string|UnitEnum|null $navigationGroup = 'Projets';

    protected static ?string $title = 'Tableau des projets';

    protected static ?string $navigationLabel = 'Tableau des projets';

    protected static ?string $slug = 'projets-tableau';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.project-board';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::guard('staff')->user();

        return $user !== null && Gate::forUser($user)->allows('viewAny', Project::class);
    }

    /** @return array<string, array{label: string, projects: Collection<int, Project>}> */
    public function getColumns(): array
    {
        /** @var User $user */
        $user = Auth::guard('staff')->user();
        $projects = Project::query()->visibleTo($user)->where('status', ProjectStatus::Active->value)
            ->with('client', 'designer', 'stages')->latest('id')->limit(300)->get();

        $columns = [];
        foreach (ProjectStageKey::cases() as $key) {
            $columns[$key->value] = [
                'label' => $key->label(),
                'projects' => $projects->filter(fn (Project $p): bool => $p->currentStage()?->stage === $key)->values(),
            ];
        }

        return $columns;
    }
}
