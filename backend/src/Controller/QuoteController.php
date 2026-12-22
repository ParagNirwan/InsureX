<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use App\Entity\Tariff;
use App\Repository\TariffRepository;
use App\Dto\QuoteRequest;
use App\Enum\Deductible;

final class QuoteController extends AbstractController
{
    #[Route('/api/quotes', name: 'app_quotes_create', methods: ['POST'])]
    public function createQuote(
        #[MapRequestPayload] QuoteRequest $quoteDTO,
        TariffRepository $tariffRepository,
    ): JsonResponse {
        $data = $tariffRepository->findBy([
            'deductible' => $quoteDTO->deductible,
        ])
            |> (fn(array $tariffs) => array_map(
                fn(Tariff $tariff) => [
                    'id' => $tariff->getId(),
                    'name' => $tariff->getName(),
                    'provider' => $tariff->getProvider()->getName(),
                    'basePrice' => $tariff->getBasePrice(),
                    'deductible' => $tariff->getDeductible()->value,
                ],
                $tariffs,
            ))
        ;
        return $this->json($data);
    }
}
