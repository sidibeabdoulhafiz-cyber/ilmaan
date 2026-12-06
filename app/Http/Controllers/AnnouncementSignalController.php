<?php

namespace App\Http\Controllers;

use App\Actions\Announcements\RecordAnnouncementSignal;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Receives the view and click beacons of the announcements shown on the public sites. */
class AnnouncementSignalController extends Controller
{
    public function __invoke(Request $request, Announcement $announcement, RecordAnnouncementSignal $record): Response
    {
        $event = $request->validate(['event' => ['required', 'in:view,click']])['event'];
        $live = $announcement->is_published && ($announcement->parent === null || $announcement->parent->is_published);
        abort_unless($live, 404);

        if (! PortfolioController::looksLikeRobot((string) $request->userAgent())) {
            $record($announcement, $event, $request->session());
        }

        return response()->noContent();
    }
}
