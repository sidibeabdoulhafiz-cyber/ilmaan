<?php

namespace App\Actions\Briefs;

use App\Enums\BriefStatus;
use App\Models\Brief;
use App\Models\BriefTemplate;
use App\Models\Pack;
use App\Models\User;

/** Opens a brief, or resumes the client's draft for the same template. */
class StartBrief
{
    public function __invoke(User $client, BriefTemplate $template, ?Pack $pack): Brief
    {
        $draft = Brief::query()
            ->where('user_id', $client->id)
            ->where('brief_template_id', $template->id)
            ->where('status', BriefStatus::Draft->value)
            ->latest('id')->first();

        if ($draft !== null) {
            if ($pack !== null && $draft->pack_id === null) {
                $draft->forceFill(['pack_id' => $pack->id])->save();
            }

            return $draft;
        }

        return Brief::query()->create([
            'brief_template_id' => $template->id,
            'entity_id' => $template->entity_id,
            'user_id' => $client->id,
            'pack_id' => $pack?->id,
            'status' => BriefStatus::Draft,
        ]);
    }
}
