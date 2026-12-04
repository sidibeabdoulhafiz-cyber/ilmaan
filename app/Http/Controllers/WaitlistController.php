<?php

namespace App\Http\Controllers;

use App\Enums\EntityStatus;
use App\Models\Entity;
use App\Models\WaitlistSignup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WaitlistController extends Controller
{
    public function store(Request $request, string $entitySlug): RedirectResponse
    {
        $entity = Entity::query()
            ->where('slug', $entitySlug)
            ->where('status', EntityStatus::ComingSoon->value)
            ->firstOrFail();

        // Honeypot: bots fill the hidden field; pretend success.
        if (filled($request->input('website'))) {
            return back()->with('waitlist_ok', true);
        }

        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
        ]);

        WaitlistSignup::query()->firstOrCreate([
            'entity_id' => $entity->id,
            'email' => mb_strtolower($data['email']),
        ]);

        return back()->with('waitlist_ok', true);
    }
}
