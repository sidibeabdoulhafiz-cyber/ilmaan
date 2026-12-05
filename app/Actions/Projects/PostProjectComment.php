<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Models\ProjectComment;
use App\Models\User;
use App\Notifications\ProjectMessage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/** Project messaging (CDC 9.1): the other side is notified. */
class PostProjectComment
{
    public function __invoke(Project $project, User $author, string $body, bool $fromTeam): ProjectComment
    {
        $comment = $project->comments()->create(['user_id' => $author->id, 'from_team' => $fromTeam, 'body' => trim($body)]);
        $excerpt = Str::limit($comment->body, 200);

        if ($fromTeam) {
            $project->client->notify(new ProjectMessage('comment', __('emails.comment_subject', ['number' => $project->number]), ['« '.$excerpt.' »'], __('emails.comment_action'), route('client.projects.show', $project).'#messages'));
        } else {
            Notification::send(ProjectTeam::of($project), new ProjectMessage('comment', __('emails.comment_team_subject', ['number' => $project->number]), [$author->name.' : « '.$excerpt.' »'], __('emails.open_project'), url('/admin/projects/'.$project->id)));
        }

        return $comment;
    }
}
