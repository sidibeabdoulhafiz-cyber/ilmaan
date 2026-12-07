<?php

namespace App\Actions\Sawa;

use App\Enums\BookingStatus;
use App\Enums\PriceUnit;
use App\Models\Booking;
use App\Models\Role;
use App\Models\Space;
use App\Models\User;
use App\Notifications\BookingRequested;
use App\Support\DocumentNumber;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * CDC 9.4: a client asks for a space on given dates. Taken dates are refused at once; the team answers with a quote.
 */
class RequestBooking
{
    /**
     * @param  array{start_date: string, end_date?: string|null, start_time?: string|null, end_time?: string|null, guests?: int|string|null, event_type?: string|null, message?: string|null}  $data
     */
    public function __invoke(User $client, Space $space, array $data): Booking
    {
        [$from, $to] = self::period($space->price_unit, $data);
        if ($from->lt(now())) {
            throw ValidationException::withMessages(['start_date' => 'Choisissez une date à venir.']);
        }
        if ($space->capacity !== null && (int) ($data['guests'] ?? 0) > $space->capacity) {
            throw ValidationException::withMessages(['guests' => 'Cet espace accueille '.$space->capacity.' personnes au plus.']);
        }

        $booking = DB::transaction(function () use ($client, $space, $data, $from, $to): Booking {
            Space::query()->lockForUpdate()->findOrFail($space->id);
            if (! $space->isFree($from, $to)) {
                throw ValidationException::withMessages(['start_date' => 'Ces dates ne sont plus libres. Regardez le calendrier et choisissez d’autres dates.']);
            }

            return Booking::query()->create([
                'number' => DocumentNumber::next('bookings', 'RES'),
                'entity_id' => $space->entity_id,
                'space_id' => $space->id,
                'user_id' => $client->id,
                'starts_at' => $from,
                'ends_at' => $to,
                'guests' => filled($data['guests'] ?? null) ? (int) $data['guests'] : null,
                'event_type' => $data['event_type'] ?? null,
                'message' => $data['message'] ?? null,
                'status' => BookingStatus::Requested,
            ]);
        });

        $team = User::permission('bookings.update')->get()->filter(fn (User $u): bool => $u->canAccessEntity($space->entity_id))
            ->merge(User::role(Role::ADMIN)->get())->unique('id');
        Notification::send($team, new BookingRequested($booking));

        return $booking;
    }

    /**
     * The booked period, end excluded: one day with hours, whole days (until midnight after the last), or nights.
     *
     * @param  array{start_date: string, end_date?: string|null, start_time?: string|null, end_time?: string|null}  $data
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function period(PriceUnit $unit, array $data): array
    {
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = filled($data['end_date'] ?? null) ? Carbon::parse((string) $data['end_date'])->startOfDay() : $start->copy();

        if ($unit->usesTimes()) {
            $from = $start->copy()->setTimeFromTimeString((string) ($data['start_time'] ?? ''));
            $to = $start->copy()->setTimeFromTimeString((string) ($data['end_time'] ?? ''));
            if ($to->lte($from)) {
                throw ValidationException::withMessages(['end_time' => 'L’heure de fin doit suivre l’heure de début.']);
            }

            return [$from, $to];
        }
        if ($unit === PriceUnit::Night) {
            if ($end->lte($start)) {
                throw ValidationException::withMessages(['end_date' => 'Le départ doit suivre l’arrivée d’au moins une nuit.']);
            }

            return [$start, $end];
        }
        if ($end->lt($start)) {
            throw ValidationException::withMessages(['end_date' => 'Le dernier jour ne peut pas précéder le premier.']);
        }

        return [$start, $end->copy()->addDay()];
    }
}
