<?php

namespace App\Support;

use App\Models\Announcement;
use App\Models\Entity;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * CDC 6: the announcements shown on one page, at most one per place: the highest priority wins.
 * A staff preview (signed link) shows its announcement even unpublished, in place of the live one.
 */
final class Announcements
{
    public const PREVIEW_PARAMETER = 'apercu-annonce';

    /** @return Collection<string, Announcement> keyed by kind */
    public static function for(Entity $entity, Request $request): Collection
    {
        $shown = Announcement::query()->liveOn($entity)->with('coupon')
            ->orderByDesc('priority')->latest('id')->get()
            ->filter(fn (Announcement $announcement): bool => $announcement->targets($request))
            ->unique(fn (Announcement $announcement): string => $announcement->kind->value)
            ->keyBy(fn (Announcement $announcement): string => $announcement->kind->value);

        if (($preview = self::preview($request)) !== null) {
            $shown->put($preview->kind->value, $preview);
        }

        return $shown;
    }

    public static function isPreview(Request $request): bool
    {
        return $request->query(self::PREVIEW_PARAMETER) !== null && $request->hasValidSignature();
    }

    private static function preview(Request $request): ?Announcement
    {
        return self::isPreview($request)
            ? Announcement::query()->with('coupon')->find((int) $request->query(self::PREVIEW_PARAMETER))
            : null;
    }
}
