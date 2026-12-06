<?php

namespace App\Console\Commands;

use App\Enums\EnrollmentStatus;
use App\Enums\SessionStatus;
use App\Models\CourseSession;
use App\Notifications\EvaluationRequested;
use Illuminate\Console\Command;

/** CDC 9.3: once a session is over, it is closed and each confirmed participant receives the satisfaction form. */
class CloseEndedSessions extends Command
{
    protected $signature = 'academy:close-sessions';

    protected $description = 'Close ended sessions and send the satisfaction form';

    public function handle(): int
    {
        $sessions = CourseSession::query()->where('status', SessionStatus::Scheduled->value)->where('ends_at', '<=', now())->get();

        foreach ($sessions as $session) {
            $session->forceFill(['status' => SessionStatus::Completed, 'evaluation_sent_at' => now()])->save();
            $session->enrollments()->where('status', EnrollmentStatus::Confirmed->value)->with('participant')->get()
                ->each(fn ($enrollment) => $enrollment->participant->notify(new EvaluationRequested($enrollment)));
        }

        $this->info($sessions->count().' session(s) closed.');

        return self::SUCCESS;
    }
}
