<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentProof;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CDC 12, plan B: the transfer receipt stays private and is shown only to the people who check payments. */
class PaymentProofFileController extends Controller
{
    public function __invoke(PaymentProof $proof): StreamedResponse
    {
        Gate::forUser(auth('staff')->user())->authorize('view', $proof);
        abort_unless(Storage::disk('local')->exists($proof->screenshot_path), 404);

        return Storage::disk('local')->response($proof->screenshot_path, 'justificatif-'.$proof->id.'.'.pathinfo($proof->screenshot_path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
