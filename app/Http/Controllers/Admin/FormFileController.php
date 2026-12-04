<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Files sent with a form stay on the private disk and are served only to authorised staff. */
class FormFileController extends Controller
{
    public function __invoke(FormSubmission $submission, string $field): StreamedResponse
    {
        Gate::forUser(auth('staff')->user())->authorize('view', $submission);

        $path = $submission->answer($field);
        abort_unless(is_string($path) && str_starts_with($path, 'form-uploads/'.$submission->form_id.'/') && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $field.'-'.$submission->id.'.'.pathinfo($path, PATHINFO_EXTENSION));
    }
}
