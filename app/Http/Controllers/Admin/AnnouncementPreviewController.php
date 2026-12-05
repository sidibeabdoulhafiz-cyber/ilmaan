<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\User;
use App\Support\Announcements;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/** CDC 6: mobile and desktop preview of an announcement before it is published. */
class AnnouncementPreviewController extends Controller
{
    public function __invoke(Announcement $announcement): View
    {
        /** @var User $user */
        $user = Auth::guard('staff')->user();
        abort_unless($user->can('view', $announcement), 403);

        $entity = $announcement->entity;
        $url = $entity === null || $entity->is_portal
            ? URL::temporarySignedRoute('portal', now()->addMinutes(30), [Announcements::PREVIEW_PARAMETER => $announcement->id])
            : URL::temporarySignedRoute('entity.home', now()->addMinutes(30), ['entitySlug' => $entity->slug, Announcements::PREVIEW_PARAMETER => $announcement->id]);

        return view('admin.announcement-preview', ['announcement' => $announcement, 'url' => $url]);
    }
}
