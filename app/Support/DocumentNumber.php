<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Sequential document numbers per year: DEV-2026-0001, FAC-2026-0001. Call inside a transaction. */
final class DocumentNumber
{
    public static function next(string $table, string $prefix): string
    {
        $base = $prefix.'-'.now()->format('Y').'-';
        $last = DB::table($table)->where('number', 'like', $base.'%')->lockForUpdate()->max('number');
        $sequence = is_string($last) ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
