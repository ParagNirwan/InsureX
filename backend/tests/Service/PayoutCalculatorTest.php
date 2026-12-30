<?php

namespace App\Tests\Service;

use App\Enum\DamageType;
use App\Enum\PaymentInterval;
use App\Service\PayoutCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use App\Service\InstallmentPlanner;

class PayoutCalculatorTest extends TestCase
{
    public static function claimCases(): array
    {
        return [
            'Burglary Full Amount' => [200000, 15000, DamageType::BURGLARY, 185000],
            'Other Types 90%' => [200000, 15000, DamageType::FIRE, 166500],
            'Claimed < Deductible' => [14999, 15000, DamageType::BURGLARY, 0],
            'Claimed = Deductible'=>[15000, 15000, DamageType::BURGLARY, 0],
        ];
    }

    #[DataProvider('claimCases')]
    public function testCalculatePayout(int $claimedCents, int $deductibleCents, DamageType $damageType, int $settlement): void
    {
        $payoutCalculator = new PayoutCalculator();
        $payout = $payoutCalculator->calculatePayout($claimedCents, $deductibleCents, $damageType);
        $this->assertSame($settlement, $payout);
    }
}
