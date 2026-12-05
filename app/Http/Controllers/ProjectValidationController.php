<?php

namespace App\Http\Controllers;

use App\Actions\Projects\RecordProjectDecision;
use App\Enums\DecisionChannel;
use App\Enums\ProjectDecisionType;
use App\Http\Controllers\Client\ProjectController;
use App\Models\ProjectStage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * CDC 9.2 secure validation link: signed and time-limited, opened without signing in.
 * Only the decision and the comment are stored; the link is spent once the stage is answered.
 */
class ProjectValidationController extends Controller
{
    public function show(ProjectStage $stage): View
    {
        $stage->load('project.entity', 'project.client');

        return view('public.validation', ['stage' => $stage, 'project' => $stage->project]);
    }

    public function decide(Request $request, ProjectStage $stage, RecordProjectDecision $record): RedirectResponse
    {
        $data = ProjectController::validateDecision($request);
        $client = $stage->project->client;
        $record($stage, ProjectDecisionType::from($data['decision']), DecisionChannel::Link, $data['comment'] ?? null, $client->name);

        return redirect()->to($request->fullUrl())->with('status', 'Merci, votre réponse est enregistrée.');
    }

    public function preview(ProjectStage $stage): Response
    {
        abort_if($stage->preview_path === null, 404);

        return Storage::disk('local')->response($stage->preview_path, null, ['Cache-Control' => 'private, max-age=600']);
    }
}
