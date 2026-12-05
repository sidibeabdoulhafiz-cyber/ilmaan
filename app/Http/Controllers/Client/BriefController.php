<?php

namespace App\Http\Controllers\Client;

use App\Actions\Briefs\StartBrief;
use App\Http\Controllers\Controller;
use App\Models\Brief;
use App\Models\BriefTemplate;
use App\Models\Pack;
use App\Models\User;
use App\Support\BriefSummary;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BriefController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('client.briefs.index', [
            'briefs' => Brief::query()->where('user_id', $user->id)->with('template')->latest('id')->get(),
        ]);
    }

    /** GET so that the sign-in redirect brings the visitor back here. */
    public function start(Request $request, StartBrief $start): RedirectResponse
    {
        $data = $request->validate([
            'template' => ['required', 'integer'],
            'pack' => ['nullable', 'integer'],
        ]);
        $template = BriefTemplate::query()->active()->findOrFail($data['template']);
        $pack = isset($data['pack'])
            ? Pack::query()->published()->where('entity_id', $template->entity_id)->find($data['pack'])
            : null;

        /** @var User $user */
        $user = $request->user();

        return redirect()->route('client.briefs.show', $start($user, $template, $pack));
    }

    public function show(Brief $brief): View
    {
        Gate::authorize('view', $brief);

        return view('client.briefs.show', [
            'brief' => $brief->load('template', 'pack'),
            'summary' => $brief->isEditable() ? [] : BriefSummary::sections($brief),
        ]);
    }

    /** Deletes an unsent draft with its answers (cascade) and its uploaded files. */
    public function destroy(Brief $brief): RedirectResponse
    {
        Gate::authorize('delete', $brief);
        Storage::disk('local')->deleteDirectory('brief-uploads/'.$brief->id);
        $brief->delete();

        return redirect()->route('client.briefs')->with('status', __('client.brief_deleted'));
    }

    public function pdf(Brief $brief): Response
    {
        Gate::authorize('view', $brief);
        abort_if($brief->isEditable(), 404);
        $brief->load('template', 'client', 'entity', 'pack');

        return Pdf::loadView('pdf.brief', ['brief' => $brief, 'summary' => BriefSummary::sections($brief)])
            ->download('brief-'.$brief->id.'.pdf');
    }
}
