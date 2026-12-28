<?php
declare(strict_types=1);

namespace App\Controller;

use App\Dto\CreateContractRequest;
use App\Exception\ContingentExhaustedException;
use App\Service\ContractService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;

final class ContractController extends AbstractController
{


    #[Route('/api/contracts', name: 'contracts', methods: ['POST'])]
    public function createContracts(#[MapRequestPayload] CreateContractRequest $request, ContractService $service): JsonResponse
    {

        try {
            $contract = $service->sign($request);
        } catch (ContingentExhaustedException) {
            return new JsonResponse(['error' => 'Tariff contingent exhausted'], 409);
        }


        return new JsonResponse([
            'contractNumber' => $contract->getContractNumber(),
            'yearlyPremium' => $contract->getYearlyPremium(),
            'status' => $contract->getStatus()->value

        ], 201);
    }
}
