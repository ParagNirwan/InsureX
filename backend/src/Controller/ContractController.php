<?php
declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;

final class ContractController extends AbstractController
{


    #[Route('/api/contracts', name: 'contracts', methods: ['POST'])]
    public function createContracts(): JsonResponse
    {
        return new JsonResponse([]);
    }
}
