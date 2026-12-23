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

final class QuoteController extends AbstractController
{
    #[Route('/api/quotes', name: 'app_quotes_create', methods: ['POST'])]
    public function createQuote(
        #[MapRequestPayload] QuoteRequest $quoteDTO,
        TariffRepository $tariffRepository,
        PriceCalculator $priceCalculator,
        EntityManagerInterface $entityManagerInterface,
    ): JsonResponse {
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

        // Step 3: Load the tariffs that match the chosen deductible.
        $tariffs = $tariffRepository->findBy([
            'deductible' => $quoteDTO->deductible,
        ]);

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

            // 4d: add a row for the JSON response to $data[] (old mapping + 'price').
            $data[] = [
                'id' => $tariff->getId(),
                'name' => $tariff->getName(),
                'provider' => $tariff->getProvider()->getName(),
                'basePrice' => $tariff->getBasePrice(),
                'deductible' => $tariff->getDeductible()->value,
                'price' => $price,
            ];
        }
        // Step 5: flush() once. This sends all INSERTs to MySQL.
        $entityManagerInterface->flush();

        // Step 6: return quoteId + results as JSON.
        return $this->json([
            'quoteId' => $quote->getId(),
            'results' => $data,
        ]);
    }
}
