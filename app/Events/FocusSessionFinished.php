<?php

namespace App\Events;

use App\Models\FocusSession;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FocusSessionFinished
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly FocusSession $session,
    ) {}
}
