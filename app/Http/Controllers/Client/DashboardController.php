<?php

namespace App\Http\Controllers\Client;

use App\Enums\BriefStatus;
use App\Enums\InvoiceStatus;
use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Models\Brief;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\User;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CurrentEntity $current): View
    {
        $portal = $current->portal();

        /** @var User $user */
        $user = $request->user();

        return view('client.dashboard', [
            'user' => $user,
            'settings' => new EntitySettings($portal),
            'nextInvoice' => Invoice::query()->whereBelongsTo($user, 'client')
                ->where('status', InvoiceStatus::Unpaid->value)->oldest('id')->first(),
            'draftBrief' => Brief::query()->where('user_id', $user->id)->where('status', BriefStatus::Draft->value)->with('template')->latest('updated_at')->first(),
            'briefCount' => Brief::query()->where('user_id', $user->id)->count(),
            'unpaidTotal' => (int) Invoice::query()->whereBelongsTo($user, 'client')->where('status', InvoiceStatus::Unpaid->value)->sum('amount'),
            'nextQuote' => Quote::query()->whereBelongsTo($user, 'client')
                ->where('status', QuoteStatus::Sent->value)->oldest('id')->first(),
        ]);
    }
}
