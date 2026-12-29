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
use App\Exception\WithdrawalNotAllowedException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use App\Enum\PaymentInterval;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// This service signs a new contract.
// It creates the customer, the contract and the installments,
// and it takes one place from the tariff's contingent.
readonly class ContractService
{
    // Symfony gives us these two services automatically (autowiring).
    // $em talks to the database. $planner splits the yearly premium into installments.
    public function __construct(
        private EntityManagerInterface $em,
        private InstallmentPlanner     $planner,
    )
    {
    }

    public function sign(CreateContractRequest $request): Contract
    {
        // Everything inside this function is ONE database transaction.
        // If any line throws an exception, the database undoes ALL changes (rollback).
        // If everything works, Doctrine saves all changes together (flush + commit).
        // Whatever the function returns, wrapInTransaction() returns too.
        return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($request) {

            // 1. Find the quote result the customer picked.
            //    find() returns null when the id does not exist, it does not throw.
            //    NotFoundHttpException becomes a 404 response automatically.
            $quoteResult = $em->find(QuoteResult::class, $request->quoteResultId);
            if (!$quoteResult) {
                throw new NotFoundHttpException("Quote Result not found with id: {$request->quoteResultId}");
            }

            // 2. Load the tariff again, this time WITH A LOCK.
            //    PESSIMISTIC_WRITE sends "SELECT ... FOR UPDATE" to MySQL.
            //    A second request for the same tariff must WAIT here
            //    until our transaction is finished.
            //    Without the lock, two requests could both read "1 left" and both sell.
            $tariff = $em->find(Tariff::class, $quoteResult->getTariff()->getId(), LockMode::PESSIMISTIC_WRITE);

            // 3. Check the contingent (how many contracts this tariff can still sell).
            //    null = unlimited, so we only check when it is NOT null.
            //    Use !== (strict). With != PHP thinks 0 == null, and the check would be skipped.
            //    The controller turns this exception into a 409.
            if ($tariff->getRemainingContingent() !== null && $tariff->getRemainingContingent() <= 0) {
                throw new ContingentExhaustedException();
            }

            // 4. Load the number counter for this year, also WITH A LOCK.
            //    find() cannot lock by "year", so we write a small DQL query.
            //    DQL uses entity and property names (s.Year), not table and column names.
            //    The lock makes sure two requests never get the same contract number.
            $year = (int)date('Y');
            $sequence = $em->createQuery('SELECT s FROM App\Entity\ContractNumberSequence s WHERE s.Year = :year')
                ->setParameter('year', $year)
                ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                ->getOneOrNullResult();

            // First contract of the year: no counter row exists yet, so we create one that starts at 0.
            if ($sequence === null) {
                $sequence = new ContractNumberSequence()
                    ->setYear($year)
                    ->setLastNumber(0);
                $em->persist($sequence);
            }

            // 5. Count up by 1 and build the contract number.
            //    %06d pads with zeros to 6 digits: 42 -> 000042, so the result is IX-2026-000042.
            $sequence->setLastNumber($sequence->getLastNumber() + 1);
            $contractNumber = sprintf('IX-%d-%06d', $year, $sequence->getLastNumber());

            // 6. Create the customer from the request data.
            //    persist() = "Doctrine, please save this object at the end".
            $customer = new Customer()
                ->setFirstName($request->firstName)
                ->setLastName($request->lastName)
                ->setPhone($request->phone)
                ->setEmail($request->email);
            $em->persist($customer);

            // 7. Create the contract.
            //    The price in QuoteResult is already in cents (a float like 21912.0).
            //    round() + (int) turn it into a whole number of cents.
            //    PaymentInterval::from(12) turns the number from the request into the enum (Monthly).
            $contract = new Contract()
                ->setContractNumber($contractNumber)
                ->setTariff($tariff)
                ->setCustomer($customer)
                ->setPaymentInterval(PaymentInterval::from($request->paymentInterval))
                ->setYearlyPremium((int)round($quoteResult->getPrice()))
                ->setStatus(Status::AKTIV)
                ->setCreatedAt(new \DateTime());
            $em->persist($contract);

            // 8. Split the yearly premium into 12, 4 or 1 installments.
            //    Every installment gets linked to the contract and saved.
            $installments = $this->planner->calculateInstallments($contract->getYearlyPremium(), $contract->getPaymentInterval(), $contract->getCreatedAt());

            foreach ($installments as $installment) {
                $installment->setContract($contract);
                $em->persist($installment);
            }

            // 9. Take one place from the contingent (only if it is limited).
            //    No persist() needed: Doctrine already manages the tariff and sees the change.
            if ($tariff->getRemainingContingent() !== null) {
                $tariff->setRemainingContingent($tariff->getRemainingContingent() - 1);
            }

            // When this function ends, Doctrine saves everything (flush) and commits.
            // The locks from steps 2 and 4 are released, and the next waiting request can continue.
            return $contract;
        });
    }

    public function withdraw(string $contractNumber): Contract
    {

        return $this->em->wrapInTransaction(function (EntityManagerInterface $entityManager) use ($contractNumber) {


            // 1. load the contract by its number, WITH a lock (DQL, as for the sequence)
            $contract = $entityManager->createQuery('SELECT c FROM App\Entity\Contract c WHERE c.ContractNumber = :number')
                ->setParameter('number', $contractNumber)
                ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                ->getOneOrNullResult();


            // 2. throw Exceptions based on situation
            if ($contract === null) {
                throw new NotFoundHttpException("Contract $contractNumber not found");
            }
            if ($contract->getStatus() === Status::WIDERRUFEN) {
                throw new WithdrawalNotAllowedException("Contract Number $contractNumber is already withdrawn");
            }
            $deadline = (clone $contract->getCreatedAt())->modify('+14 days');
            if (new \DateTime() > $deadline) {
                throw new WithdrawalNotAllowedException("Withdrawal period for $contractNumber has ended");
            }

            //3. Withdrawal
            $contract->setStatus(Status::WIDERRUFEN);
            foreach ($contract->getInstallment() as $installment) {
                if (!$installment->isPaid()) {
                    $entityManager->remove($installment);
                }
            }

            //give the slot back to the tariff. Load the tariff with a lock, because a parallel sign() could be changing the contingent at that moment:
            $tariff = $entityManager->find(Tariff::class, $contract->getTariff()->getId(), LockMode::PESSIMISTIC_WRITE);
            if ($tariff->getRemainingContingent() !== null) {
                $tariff->setRemainingContingent($tariff->getRemainingContingent() + 1);
            }
            return $contract;
        });
    }
}
