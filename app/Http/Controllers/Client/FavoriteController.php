<?php

namespace App\Http\Controllers\Client;

use App\Enums\PortfolioStatus;
use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** « Mes favoris » (CDC 10): the published case studies the client gave a heart to. */
class FavoriteController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('client.favorites', [
            'items' => PortfolioItem::query()->where('status', PortfolioStatus::Published->value)
                ->whereHas('reactions', fn ($q) => $q->where('user_id', $user->id))
                ->with('cover', 'entity')->latest('published_at')->get(),
        ]);
    }
}
