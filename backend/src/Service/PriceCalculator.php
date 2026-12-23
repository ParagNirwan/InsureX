<?php
namespace App\Service;

use App\Dto\QuoteRequest;
use App\Entity\Tariff;
class PriceCalculator
{
    public function calculatePrice(
        QuoteRequest $quoteRequestDTO,
        Tariff $tariff,
    ): float {
        $currentYear = (int) date('Y');
        $factor = 1;
        $finalPrice =
            $tariff->getBasePrice() *
            (1 - $tariff->getDeductible()->discount());
        if ($quoteRequestDTO->driverAge <= 24) {
            $factor += 0.05;
        }
        if ($quoteRequestDTO->carYear < $currentYear - 10) {
            $factor += 0.05;
        }

        return round($finalPrice * $factor, 2);
    }
}
