<?php

namespace App\Http\Controllers\Client;

use App\Actions\Projects\PostProjectComment;
use App\Actions\Projects\RecordProjectDecision;
use App\Enums\DecisionChannel;
use App\Enums\ProjectDecisionType;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\User;
use App\Support\EntitySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('client.projects.index', [
            'projects' => Project::query()->where('user_id', $user->id)->with('stages')->latest('id')->get(),
        ]);
    }

    public function show(Project $project): View
    {
        Gate::authorize('view', $project);
        $project->load('stages', 'decisions.stage', 'comments.author', 'designer', 'entity', 'pack');

        return view('client.projects.show', [
            'project' => $project,
            'current' => $project->currentStage(),
            'whatsapp' => (new EntitySettings($project->entity))->get('contacts.whatsapp'),
        ]);
    }

    public function decide(Request $request, Project $project, ProjectStage $stage, RecordProjectDecision $record): RedirectResponse
    {
        Gate::authorize('decide', $project);
        abort_unless($stage->project_id === $project->id, 404);
        $data = self::validateDecision($request);

        /** @var User $user */
        $user = $request->user();
        $record($stage, ProjectDecisionType::from($data['decision']), DecisionChannel::Platform, $data['comment'] ?? null, $user->name, $user);

        return redirect()->route('client.projects.show', $project)->with('status', 'Merci, votre réponse est enregistrée.');
    }

    public function comment(Request $request, Project $project, PostProjectComment $post): RedirectResponse
    {
        Gate::authorize('comment', $project);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);

        /** @var User $user */
        $user = $request->user();
        $post($project, $user, $data['body'], fromTeam: false);

        return redirect()->to(route('client.projects.show', $project).'#messages')->with('status', 'Message envoyé.');
    }

    public function preview(Project $project, ProjectStage $stage): Response
    {
        Gate::authorize('view', $project);
        abort_unless($stage->project_id === $project->id && $stage->preview_path !== null, 404);

        return Storage::disk('local')->response($stage->preview_path, null, ['Cache-Control' => 'private, max-age=600']);
    }

    public function download(Project $project): Response
    {
        Gate::authorize('download', $project);

        if ($project->delivery_path === null) {
            return redirect()->away((string) $project->delivery_url);
        }

        return Storage::disk('local')->download($project->delivery_path);
    }

    /** @return array{decision: string, comment?: string|null} */
    public static function validateDecision(Request $request): array
    {
        /** @var array{decision: string, comment?: string|null} */
        return $request->validate([
            'decision' => ['required', Rule::in([ProjectDecisionType::Approved->value, ProjectDecisionType::ChangesRequested->value])],
            'comment' => ['nullable', 'string', 'max:3000', Rule::requiredIf($request->input('decision') === ProjectDecisionType::ChangesRequested->value)],
        ], ['comment.required' => 'Dites-nous ce que vous souhaitez changer.']);
    }
}
