<?php

namespace App\Service;

use App\Entity\Installment;
use App\Enum\PaymentInterval;

class InstallmentPlanner
{
    /**
     * @throws \DateMalformedStringException
     */
    public function calculateInstallments(int $yearlyPremiumCents, PaymentInterval $interval, \DateTime $start): array
    {
        $baseAmount = intdiv($yearlyPremiumCents, $interval->value);
        $installments = [];
        $date = clone $start;
        $step = 12 / $interval->value;
        for ($i = 1; $i <= $interval->value; $i++) {

            $installments[] = new Installment()
                ->setAmountCents($baseAmount)
                ->setDueDate(clone $date)
                ->setPaid(false);
            $date->modify("$step months");

            if ($i === $interval->value) {
                $installments[$i-1]->setAmountCents($yearlyPremiumCents - (($interval->value -1) * $baseAmount));
            }
        }


        return $installments;
    }
}

