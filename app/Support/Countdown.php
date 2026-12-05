<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** "2 j 03 h 12 min 05 s" until a date: written on the server, then kept running in the browser. */
final class Countdown
{
    public static function text(Carbon $endsAt): string
    {
        $seconds = max(0, (int) now()->diffInSeconds($endsAt, false));
        $days = intdiv($seconds, 86400);
        $seconds %= 86400;

        return ($days > 0 ? $days.' j ' : '').sprintf('%02d h %02d min %02d s', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }
}
