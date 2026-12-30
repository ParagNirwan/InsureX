<?php

namespace App\Enum;

enum ClaimStatus: string
{
    case REPORTED = "Reported";
    case IN_PROGRESS = "In Progress";

    case ACCEPTED = "Accepted";
    case REJECTED = "Rejected";

    public function canTransitionTo(ClaimStatus $next): bool
    {
        return match ($this) {
            ClaimStatus::REPORTED => $next === ClaimStatus::IN_PROGRESS,
            ClaimStatus::IN_PROGRESS => $next === ClaimStatus::ACCEPTED || $next === ClaimStatus::REJECTED,
            ClaimStatus::REJECTED => false,
            ClaimStatus::ACCEPTED => false,
        };
    }

}
