<?php
declare(strict_types=1);

namespace App\Controller;

use App\Dto\CreateContractRequest;
use App\Entity\Contract;
use App\Entity\Installment;
use App\Exception\ContingentExhaustedException;
use App\Exception\WithdrawalNotAllowedException;
use App\Repository\ContractRepository;
use App\Service\ContractService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\ConstraintViolationListInterface;

final class ContractController extends AbstractController
{
    #[Route('/api/contracts', name: 'contracts', methods: ['POST'])]
    public function createContracts(
        #[MapRequestPayload] CreateContractRequest $request,
        ContractService $service,
    ): JsonResponse {
        try {
            $contract = $service->sign($request);
        } catch (ContingentExhaustedException) {
            return new JsonResponse(
                ['error' => 'Tariff contingent exhausted'],
                409,
            );
        }

        return new JsonResponse(
            [
                'contractNumber' => $contract->getContractNumber(),
                'yearlyPremium' => $contract->getYearlyPremium(),
                'status' => $contract->getStatus()->value,
            ],
            201,
        );
    }

    #[Route(
        '/api/contracts/{contractNumber}',
        name: 'findContractById',
        methods: ['GET'],
    )]
    public function findContractById(
        ContractRepository $contractRepository,
        string $contractNumber,
    ): JsonResponse {
        $contract = $contractRepository->findOneBy([
            'ContractNumber' => $contractNumber,
        ]);
        if ($contract === null) {
            return new JsonResponse(['error' => 'Contract Not Found'], 404);
        }

        // Build the JSON by hand. $this->json($contract) would follow the relations
        // (contract -> customer -> contracts -> ...) in a circle and fail.
        return $this->json([
            'contractNumber' => $contract->getContractNumber(),
            'yearlyPremium' => $contract->getYearlyPremium(),
            'status' => $contract->getStatus()->value,
            'paymentInterval' => $contract->getPaymentInterval()->value,
            'createdAt' => $contract->getCreatedAt()->format('Y-m-d'),
            // getInstallment() is a Doctrine Collection, toArray() makes it a PHP array for array_map.
            'installments' => array_map(
                fn(Installment $installment) => [
                    'amountCents' => $installment->getAmountCents(),
                    'dueDate' => $installment->getDueDate()->format('Y-m-d'),
                    'paid' => $installment->isPaid(),
                ],
                $contract->getInstallment()->toArray(),
            ),
        ]);
    }

    #[Route(
        '/api/contracts/withdraw/{contractNumber}',
        name: 'withdrawContract',
        methods: ['POST'],
    )]
    public function withdrawContract(
        ContractService $contractService,
        string $contractNumber,
    ): JsonResponse {
        try {
            $contract = $contractService->withdraw($contractNumber);
        } catch (WithdrawalNotAllowedException $e) {
            return new JsonResponse(['error' => $e->getMessage()], 409);
        }
        return $this->json([
            'contractNumber' => $contract->getContractNumber(),
            'status' => $contract->getStatus()->value,
        ]);
    }
}
