<?php

namespace App\Service;

use App\Enum\DamageType;

readonly class PayoutCalculator
{
    public function calculatePayout(int $claimedCents, int $deductibleCents, DamageType $damageType): int
    {

        if($claimedCents<= $deductibleCents){
            return 0;
        }
        $payout = $claimedCents - $deductibleCents;

        if ($damageType !== DamageType::BURGLARY) {
            $payout = intdiv(($payout*90),100 );
        }
        return $payout;
    }
}
