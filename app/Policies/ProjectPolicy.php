<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * CDC 3.1: a client never sees another client's project; a designer only sees the projects assigned to them.
 */
class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('projects.view') || Project::query()->where('designer_id', $user->id)->exists();
    }

    public function view(User $user, Project $project): bool
    {
        return $this->owns($user, $project) || $this->work($user, $project) || $this->staffSees($user, $project);
    }

    public function create(User $user): bool
    {
        return $user->can('projects.create');
    }

    /** Assign, change the status, deliver. */
    public function update(User $user, Project $project): bool
    {
        return $user->can('projects.update') && $user->canAccessEntity($project->entity_id);
    }

    /** Send a stage to the client, close an internal stage, write to the client: the assigned designer or a project manager. */
    public function work(User $user, Project $project): bool
    {
        return $project->designer_id === $user->id || $this->update($user, $project);
    }

    /** Record a decision received on WhatsApp or by email (chief designer). */
    public function recordDecision(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }

    /** Approve or ask for changes from the client space: the client who owns the project only. */
    public function decide(User $user, Project $project): bool
    {
        return $this->owns($user, $project);
    }

    public function comment(User $user, Project $project): bool
    {
        return $this->owns($user, $project) || $this->work($user, $project);
    }

    /** Final files: the client once everything is paid; the team at any time. */
    public function download(User $user, Project $project): bool
    {
        if (! $project->hasDelivery()) {
            return false;
        }

        return $this->owns($user, $project) ? $project->isPaidUp() : $this->view($user, $project);
    }

    public function delete(User $user, Project $project): bool
    {
        return false;
    }

    private function owns(User $user, Project $project): bool
    {
        return $project->user_id === $user->id;
    }

    private function staffSees(User $user, Project $project): bool
    {
        return $user->can('projects.view') && $user->canAccessEntity($project->entity_id);
    }
}
