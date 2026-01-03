<?php

namespace App\Observers;

use App\Models\Confirmation;

class ConfirmationObserver
{
    public function created(Confirmation $confirmation): void
    {
        $confirmation->loadMissing('report.user');

        if ($confirmation->report?->user) {
            $confirmation->report->user->increment('reputation_points', 1);
        }
    }

    public function deleted(Confirmation $confirmation): void
    {
        $confirmation->loadMissing('report.user');

        if ($confirmation->report?->user) {
            // prevent going below 0
            $user = $confirmation->report->user;
            if ($user->reputation_points > 0) {
                $user->decrement('reputation_points', 1);
            }
        }
    }
}
