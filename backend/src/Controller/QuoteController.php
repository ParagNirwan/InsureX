<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use App\Repository\TariffRepository;
use App\Dto\QuoteRequest;
use App\Service\PriceCalculator;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Quote;
use DateTimeImmutable;
use App\Entity\QuoteResult;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use App\Enum\Deductible;
use App\Repository\QuoteResultRepository;

final class QuoteController extends AbstractController
{
    #[Route('/api/quotes', name: 'app_quotes_create', methods: ['POST'])]
    public function createQuote(
        #[MapRequestPayload] QuoteRequest $quoteDTO,
        TariffRepository                  $tariffRepository,
        PriceCalculator                   $priceCalculator,
        EntityManagerInterface            $entityManagerInterface,
        QuoteResultRepository             $quoteResultRepository,
        #[MapQueryParameter] ?Deductible  $deductible = null,
    ): JsonResponse
    {
        // Step 1: Build a Quote entity from the validated form data (the DTO).
        $quote = new Quote();
        $quote->setCarBrand($quoteDTO->carBrand);
        $quote->setCarYear($quoteDTO->carYear);
        $quote->setCreatedAt(new DateTimeImmutable());
        $quote->setDeductible($quoteDTO->deductible);
        $quote->setPostcode($quoteDTO->postcode);
        $quote->setDriverAge($quoteDTO->driverAge);

        // Step 2: Tell Doctrine to track the quote. Nothing is in the database yet.
        $entityManagerInterface->persist($quote);

        // Step 3: Load all the tariffs.
        $tariffs = $tariffRepository->findAll();

        // Step 4: For each tariff, calculate a price and create one QuoteResult.
        $data = [];
        foreach ($tariffs as $tariff) {
            // 4a: Calculate the price for this driver and this tariff.
            $price = $priceCalculator->calculatePrice($quoteDTO, $tariff);

            // 4b: Create the result row: which quote, which tariff, what price.
            $result = new QuoteResult()
                ->setQuote($quote)
                ->setTariff($tariff)
                ->setPrice($price);

            // 4c: persist the result (same as step 2).

            $entityManagerInterface->persist($result);
        }
        // Step 5: flush() once. This sends all INSERTS to MySQL.
        $entityManagerInterface->flush();

        // Step 5b:
        $results = $quoteResultRepository->findByQuoteSortedByPrice(
            $quote,
            $deductible,
        );

        //Step 5C:
        foreach ($results as $result) {
            $data[] = [
                'id' => $result->getTariff()->getId(),
                'name' => $result->getTariff()->getName(),
                'provider' => $result->getTariff()->getProvider()->getName(),
                'basePrice' => $result->getTariff()->getBasePrice(),
                'deductible' => $result->getTariff()->getDeductible()->value,
                'price' => $result->getPrice(),
                'quoteResultId' => $result->getId(),
            ];
        }

        // Step 6: return quoteId + results as JSON.
        return $this->json([
            'quoteId' => $quote->getId(),
            'results' => $data,
        ]);
    }
}
