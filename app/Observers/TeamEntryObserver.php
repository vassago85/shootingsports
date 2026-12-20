<?php

namespace App\Observers;

use App\Models\TeamEntry;
use App\Services\Directors\NotifyDirectorsOfSignup;

class TeamEntryObserver
{
    public function created(TeamEntry $teamEntry): void
    {
        app(NotifyDirectorsOfSignup::class)->teamEntered($teamEntry);
    }
}
