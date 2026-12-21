<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\TariffRepository;
use App\Entity\Tariff;
final class TariffController extends AbstractController
{
    #[Route('/api/tariffs', name: 'app_tariffs_list', methods: ['GET'])]
    public function tariffList(TariffRepository $tariffRepository): JsonResponse
    {
        $data = $tariffRepository->findAll()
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
