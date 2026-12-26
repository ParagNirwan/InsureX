<?php

namespace App\Repository;

use App\Entity\QuoteResult;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Quote;
use App\Enum\Deductible;

/**
 * @extends ServiceEntityRepository<QuoteResult>
 */
class QuoteResultRepository extends ServiceEntityRepository
{

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, QuoteResult::class);
    }

    //    /**
    //     * @return QuoteResult[] Returns an array of QuoteResult objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('q')
    //            ->andWhere('q.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('q.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?QuoteResult
    //    {
    //        return $this->createQueryBuilder('q')
    //            ->andWhere('q.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /** @return QuoteResult[] */
    public function findByQuoteSortedByPrice(
        Quote $quote,
        ?Deductible $deductible,
    ): array {
        $qb = $this->createQueryBuilder('qr')
            ->join('qr.tariff', 't') // r.tariff as t
            ->andWhere('qr.quote = :quote') // r.quote = :quote
            ->setParameter('quote', $quote)
            ->orderBy('qr.price', 'ASC'); // r.price, cheapest first

        if ($deductible !== null) {
            // add an andWhere on t.deductible, plus setParameter
            $qb->andWhere('t.deductible = :deductible');
            $qb->setParameter('deductible', $deductible);
        }

        return $qb->getQuery()->getResult();
    }
}
