<?php

namespace App\Actions\Portfolio;

use App\Enums\PortfolioStatus;
use App\Models\PortfolioItem;
use Illuminate\Validation\ValidationException;

/** CDC 10: publication only with the client's consent, alt text everywhere and a cover. */
class PublishPortfolioItem
{
    public function __invoke(PortfolioItem $item, bool $publish = true): PortfolioItem
    {
        if (! $publish) {
            $item->forceFill(['status' => PortfolioStatus::Draft])->save();

            return $item;
        }
        if ($blockers = $item->publicationBlockers()) {
            throw ValidationException::withMessages(['status' => implode(' ', $blockers)]);
        }
        $item->forceFill(['status' => PortfolioStatus::Published, 'published_at' => $item->published_at ?? now()])->save();

        return $item;
    }
}
