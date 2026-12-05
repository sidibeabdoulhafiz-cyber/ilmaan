<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV for spreadsheets: UTF-8 with BOM, semicolons, and cells that cannot run as formulas. */
final class CsvExport
{
    /**
     * @param  array<int, string>  $header
     * @param  array<int, array<int, string|int|null>>  $rows
     */
    public static function download(string $filename, array $header, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';');
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn (string|int|null $cell): string|int|null => is_string($cell) ? self::safe($cell) : $cell, $row), ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
