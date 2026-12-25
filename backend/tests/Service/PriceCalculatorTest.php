<?php

namespace App\Tests\Service;

use App\Dto\QuoteRequest;
use App\Entity\Tariff;
use App\Enum\Deductible;
use App\Service\PriceCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PriceCalculatorTest extends TestCase
{
    /**
     * Base price 400 with Deductible::UpperMid (20% off) gives 320 before surcharges.
     * Each surcharge adds 5% of that: one gives 336, both give 352.
     *
     * @return array<string, array{int, int, float}> [driverAge, carAge, expectedPrice]
     */
    public static function priceCases(): array
    {
        return [
            'adult driver, new car' => [30, 0, 320.0],
            'young driver aged 23' => [23, 0, 336.0],
            'driver aged 24 is still young' => [24, 0, 336.0],
            'driver aged 25 is not young' => [25, 0, 320.0],
            'car exactly 10 years old is not old' => [30, 10, 320.0],
            'car 11 years old is old' => [30, 11, 336.0],
            'car 12 years old is old' => [30, 12, 336.0],
            'young driver and old car add up' => [23, 12, 352.0],
        ];
    }

    #[DataProvider('priceCases')]
    public function testCalculatesPrice(int $driverAge, int $carAge, float $expected): void
    {
        $tariff = new Tariff();
        $tariff->setBasePrice(400);
        $tariff->setDeductible(Deductible::UpperMid);

        $request = new QuoteRequest(
            carBrand: 'VW',
            carYear: (int) date('Y') - $carAge,
            driverAge: $driverAge,
            postcode: '10115',
            deductible: Deductible::UpperMid,
        );

        $price = (new PriceCalculator())->calculatePrice($request, $tariff);

        $this->assertSame($expected, $price);
    }
}
