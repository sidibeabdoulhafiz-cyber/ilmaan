<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * The user guides (client and team), written in Markdown in resources/guides (D063).
 * Rendered without raw HTML; each section gets an anchor for the table of contents.
 */
final class Guide
{
    public const CLIENT = 'client';

    public const ADMIN = 'admin';

    /** @return array{html: string, toc: array<int, array{id: string, title: string}>} */
    public static function render(string $name): array
    {
        abort_unless(in_array($name, [self::CLIENT, self::ADMIN], true), 404);
        $markdown = (string) file_get_contents(resource_path('guides/'.$name.'.md'));
        $html = Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        $toc = [];
        $html = (string) preg_replace_callback('#<h2>(.*?)</h2>#s', function (array $match) use (&$toc): string {
            $title = html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $id = 'section-'.(count($toc) + 1);
            $toc[] = ['id' => $id, 'title' => $title];

            return '<h2 id="'.$id.'">'.$match[1].'</h2>';
        }, $html);

        return ['html' => $html, 'toc' => $toc];
    }

    public static function updatedAt(string $name): \DateTimeInterface
    {
        return Carbon::createFromTimestamp((int) filemtime(resource_path('guides/'.$name.'.md')));
    }
}
