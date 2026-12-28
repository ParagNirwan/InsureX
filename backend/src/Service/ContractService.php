<?php

namespace App\Service;

use App\Dto\CreateContractRequest;
use App\Entity\Contract;
use App\Entity\ContractNumberSequence;
use App\Entity\Customer;
use App\Entity\QuoteResult;
use App\Entity\Tariff;
use App\Enum\Status;
use App\Exception\ContingentExhaustedException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use App\Enum\PaymentInterval;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

readonly class ContractService
{
    public function __construct(
        private EntityManagerInterface $em,
        private InstallmentPlanner     $planner,
    )
    {
    }

    public function sign(CreateContractRequest $request): Contract
    {
        return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($request) {
            $quoteResult = $em->find(QuoteResult::class, $request->quoteResultId);
            if (!$quoteResult) {
                throw new NotFoundHttpException("Quote Result not found with id: {$request->quoteResultId}");
            }
            $tariff = $em->find(Tariff::class, $quoteResult->getTariff()->getId(), LockMode::PESSIMISTIC_WRITE);

            if ($tariff->getRemainingContingent() !== null && $tariff->getRemainingContingent() <= 0) {
                throw new ContingentExhaustedException();
            }

            $year = (int)date('Y');
            $sequence = $em->createQuery('SELECT s FROM App\Entity\ContractNumberSequence s WHERE s.Year = :year')
                ->setParameter('year', $year)
                ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                ->getOneOrNullResult();

            if ($sequence === null) {
                $sequence = new ContractNumberSequence()
                    ->setYear($year)
                    ->setLastNumber(0);
                $em->persist($sequence);
            }
            $sequence->setLastNumber($sequence->getLastNumber() + 1);
            $contractNumber = sprintf('IX-%d-%06d', $year, $sequence->getLastNumber());

            //CREATE CUSTOMER
            $customer = new Customer()
                ->setFirstName($request->firstName)
                ->setLastName($request->lastName)
                ->setPhone($request->phone)
                ->setEmail($request->email);
            $em->persist($customer);

            //CREATE CONTRACT
            $contract = new Contract()
                ->setContractNumber($contractNumber)
                ->setTariff($tariff)
                ->setCustomer($customer)
                ->setPaymentInterval(PaymentInterval::from($request->paymentInterval))
                ->setYearlyPremium((int)round($quoteResult->getPrice() * 100))
                ->setStatus(Status::AKTIV)
                ->setCreatedAt(new \DateTime());
            $em->persist($contract);


            $installments = $this->planner->calculateInstallments($contract->getYearlyPremium(), $contract->getPaymentInterval(), $contract->getCreatedAt());

            foreach ($installments as $installment) {
                $installment->setContract($contract);
                $em->persist($installment);
            }

            if($tariff->getRemainingContingent()!==null){
                $tariff->setRemainingContingent($tariff->getRemainingContingent() - 1);
            }

            return $contract;
        });
    }
}
