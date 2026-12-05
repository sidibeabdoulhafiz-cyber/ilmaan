<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** Who hears about a project: its project managers (chief designer) and the assigned designer; the administrators as a fallback. */
final class ProjectTeam
{
    /** @return Collection<int, User> */
    public static function of(Project $project): Collection
    {
        $team = User::permission('projects.update')->get()
            ->filter(fn (User $u): bool => $u->isTeamMember() && $u->canAccessEntity($project->entity_id));
        if ($team->isEmpty()) {
            $team = User::role(Role::ADMIN)->get();
        }
        if ($project->designer !== null) {
            $team->push($project->designer);
        }

        return $team->unique('id')->values();
    }
}
