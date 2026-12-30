<?php

namespace App\Controller;

use App\Dto\ChangeClaimStatusRequest;
use App\Dto\CreateClaimRequest;
use App\Entity\Claim;

use App\Enum\ClaimStatus;
use App\Enum\DamageType;
use App\Enum\Status;
use App\Repository\ClaimRepository;
use App\Repository\ContractRepository;
use App\Service\PayoutCalculator;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Doctrine\ORM\EntityManagerInterface;

final class ClaimController extends AbstractController
{

    #[Route('/api/claims', name: 'app_claims_create', methods: ['POST'])]
    public function createClaim(
        ContractRepository                      $contractRepository,
        #[MapRequestPayload] CreateClaimRequest $createClaimRequest,
        EntityManagerInterface                  $entityManager,
    ): JsonResponse
    {
        $contract = $contractRepository->findOneBy(["ContractNumber" => $createClaimRequest->contractNumber]);
        if (!$contract) {
            throw $this->createNotFoundException("Contract not found with the ID Provided");
        }
        if ($contract->getStatus() !== Status::AKTIV) {
            return $this->json([
                'message' => "Contract is inactive",
            ], 409);
        }
        $contractBeginDate = $contract->getCreatedAt()->format("Y-m-d");
        $damageDate = $createClaimRequest->damageDate->format("Y-m-d");

        if ($damageDate < $contractBeginDate) {
            return $this->json([
                'message' => "Damage date is Incorrect. Damage Date cannot start before contract begins.",
            ], 409);
        }

        $claim = new Claim()
            ->setCreatedAt(new DateTimeImmutable())
            ->setStatus(ClaimStatus::REPORTED)
            ->setClaimedAmountCents($createClaimRequest->claimedAmountCents)
            ->setDamageDate($createClaimRequest->damageDate)
            ->setDamageType(DamageType::from($createClaimRequest->damageType))
            ->setDescription($createClaimRequest->description)
            ->setContract($contract);

        $entityManager->persist($claim);
        $entityManager->flush();

        return $this->json([
            "message" => "Claim successfully created",
            "claimId" => $claim->getId(),
            "status" => $claim->getStatus()->value,],
            201);
    }

    #[Route('/api/claims/{id<\d+>}/status', name: 'app_claims_updateStatus', methods: ['POST'])]
    public function updateClaimStatus(ClaimRepository $claimRepository, EntityManagerInterface $entityManager, PayoutCalculator $poc, #[MapRequestPayload] ChangeClaimStatusRequest $changeRequest, int $id): JsonResponse
    {
        //find claim Exists or not
        $claim = $claimRepository->find($id);
        if (!$claim) {
            return $this->json(["message" => "Claim not found with the ID provided"], 404);
        }

        //Code to get deductible Cents
        $contract = $claim->getContract();
        $tariff = $contract->getTariff();
        $deductible = $tariff->getDeductible();


        $damageType = $claim->getDamageType();
        if ($claim->getStatus()->canTransitionTo(ClaimStatus::from($changeRequest->updateStatusTo))) {

            $claim->setStatus(ClaimStatus::from($changeRequest->updateStatusTo));
            if ($changeRequest->updateStatusTo === ClaimStatus::ACCEPTED->value) {
                $claim->setPayoutCents($poc->calculatePayout($claim->getClaimedAmountCents(), $deductible->value * 100, $damageType));

            }
        } else {
            return $this->json(["message" => "Invalid Status Update Requested"], 409);
        }

        $entityManager->flush();

        return $this->json(["status" => $claim->getStatus(), "payout" => $claim->getPayoutCents()], 200);
    }

    #[Route('/api/claims/{id<\d+>}', name: 'app_claims_getClaim', methods: ['GET'])]
    public function getClaimDetails(ClaimRepository $cr, int $id): JsonResponse
    {
        $claim = $cr->find($id);
        if (!$claim) {
            return $this->json(["message" => "Claim not found with the ID provided"], 404);
        }
        return $this->json([
            "id" => $claim->getId(),
            "status" => $claim->getStatus()->value,
            "claimedAmountCents" => $claim->getClaimedAmountCents(),
            "payout" => $claim->getPayoutCents(),
            "damageType" => $claim->getDamageType()->value,
            "description" => $claim->getDescription(),
            "damageDate" => $claim->getDamageDate()->format("Y-m-d"),
        ], 200);
    }

}
