<?php

namespace App\Tests\Service;

use App\Enum\PaymentInterval;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use App\Service\InstallmentPlanner;

final class InstallmentPlannerTest extends TestCase
{
    public static function cases(): array
    {
        return [
            '100001 with Monthly' => [100001,PaymentInterval::Monthly, new \DateTime(), 8338],
            '100001 with Quarterly' => [100001,PaymentInterval::Quarterly, new \DateTime(), 25001],
            '100001 with Yearly' => [100001,PaymentInterval::Yearly, new \DateTime(), 100001]
        ];
    }

    #[DataProvider('cases')]
    public function testCalculateInstallmentPlanner(int $yearlyPremiumCents, PaymentInterval $interval, \DateTime $start,int $lastInstallment ): void
    {
        $installmentPlanner = new InstallmentPlanner();
        $result = $installmentPlanner->calculateInstallments($yearlyPremiumCents, $interval, $start);
        $this->assertEquals(end($result)->getAmountCents(),$lastInstallment);

    }

}
