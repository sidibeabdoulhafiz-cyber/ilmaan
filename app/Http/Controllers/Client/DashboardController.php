<?php

namespace App\Http\Controllers\Client;

use App\Enums\BriefStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\LicenseStatus;
use App\Enums\QuoteStatus;
use App\Enums\StageStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Brief;
use App\Models\CreditLedgerEntry;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\PartnerProfile;
use App\Models\PortfolioReaction;
use App\Models\ProductLicense;
use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\Quote;
use App\Models\User;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use App\Support\ReferralSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'stageToReview' => ProjectStage::query()->where('status', StageStatus::AwaitingClient->value)
                ->whereHas('project', fn ($query) => $query->where('user_id', $user->id))->with('project')->oldest('sent_at')->first(),
            'projectCount' => Project::query()->where('user_id', $user->id)->count(),
            'favoriteCount' => PortfolioReaction::query()->where('user_id', $user->id)->count(),
            'courseCount' => Enrollment::query()->where('user_id', $user->id)->where('status', '!=', EnrollmentStatus::Cancelled->value)->count(),
            'bookingCount' => Booking::query()->where('user_id', $user->id)->count(),
            'productCount' => ProductLicense::query()->where('user_id', $user->id)->where('status', LicenseStatus::Active->value)->count(),
            'creditBalance' => CreditLedgerEntry::balanceOf($user),
            'referralsOpen' => ReferralSettings::enabled(),
            'isPartner' => PartnerProfile::activeFor($user->id) !== null,
            'briefCount' => Brief::query()->where('user_id', $user->id)->count(),
            'unpaidTotal' => (int) Invoice::query()->whereBelongsTo($user, 'client')->where('status', InvoiceStatus::Unpaid->value)->sum(DB::raw('amount - credit_used')),
            'nextQuote' => Quote::query()->whereBelongsTo($user, 'client')
                ->where('status', QuoteStatus::Sent->value)->oldest('id')->first(),
        ]);
    }
}
