<?php

namespace App\Actions\Projects;

use App\Enums\BriefStatus;
use App\Models\Brief;
use App\Models\Project;

/** CDC 8.2 output: a submitted brief opens its project automatically (once). */
class CreateProjectFromBrief
{
    public function __construct(private readonly CreateProject $create) {}

    public function __invoke(Brief $brief): ?Project
    {
        if ($brief->status === BriefStatus::Draft) {
            return null;
        }

        return Project::query()->where('brief_id', $brief->id)->first() ?? ($this->create)([
            'entity_id' => $brief->entity_id,
            'user_id' => $brief->user_id,
            'brief_id' => $brief->id,
            'quote_id' => $brief->quote_id,
            'pack_id' => $brief->pack_id,
            'title' => $brief->template->name,
        ]);
    }
}
