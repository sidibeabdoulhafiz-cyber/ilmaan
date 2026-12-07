<?php

namespace App\Http\Controllers\Client;

use App\Actions\Sawa\RequestBooking;
use App\Enums\BookingStatus;
use App\Enums\EntityStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** CDC 9.4: the client asks for a space, follows the quote and the deposit, and may withdraw an open request. */
class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = Booking::query()->where('user_id', $this->user($request)->id)
            ->with('space.entity', 'quote.invoices')->latest()->get();

        return view('client.bookings.index', ['bookings' => $bookings]);
    }

    public function create(Space $space): View
    {
        abort_unless(self::bookable($space), 404);

        return view('client.bookings.create', ['space' => $space, 'taken' => $space->takenPeriods()]);
    }

    public function store(Request $request, Space $space, RequestBooking $book): RedirectResponse
    {
        abort_unless(self::bookable($space), 404);
        $times = $space->price_unit->usesTimes();
        $data = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:'.now()->addYears(2)->toDateString()],
            'end_date' => [$times ? 'nullable' : 'required', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before:'.now()->addYears(2)->toDateString()],
            'start_time' => [$times ? 'required' : 'nullable', 'date_format:H:i'],
            'end_time' => [$times ? 'required' : 'nullable', 'date_format:H:i'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'event_type' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $book($this->user($request), $space, $data);

        return redirect()->route('client.bookings')->with('status', __('sawa.sent'))->with('push_offer', true);
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        Gate::forUser($this->user($request))->authorize('cancel', $booking);
        $booking->forceFill(['status' => BookingStatus::Cancelled])->save();

        return redirect()->route('client.bookings')->with('status', __('sawa.cancelled'));
    }

    /** Published, on a site that is open to the public. */
    public static function bookable(Space $space): bool
    {
        return $space->is_published && $space->entity->status === EntityStatus::Active;
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
