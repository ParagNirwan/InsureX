<?php

namespace App\Tests\Controller;

use App\Entity\Contract;
use App\Entity\Provider;
use App\Entity\Quote;
use App\Entity\QuoteResult;
use App\Entity\Tariff;
use App\Enum\Deductible;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ContractControllerTest extends WebTestCase
{
    public function testSignReturn409AndChangesNothingWhenContingentIsZero(): void
    {
        //Get Details
        $client = static::createClient();

        // Persist Data with Entity Manager
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);


        //Make Provider
        $provider = new Provider()
            ->setName("TK");
        $entityManager->persist($provider);

        //Make Tariff and Set Contingent to 0
        $tariff = new Tariff()
            ->setName("Test Tariff")
            ->setProvider($provider)
            ->setDeductible(Deductible::LowerMid)
            ->setRemainingContingent(0)
            ->setBasePrice("100001");
        $entityManager->persist($tariff);
        //Make Sure there is Tariff before we save Quote
        $entityManager->flush();

        //Make a Quote
        $quote = new Quote()
            ->setDeductible(Deductible::LowerMid)
            ->setCreatedAt(new \DateTimeImmutable())
            ->setCarBrand("Porsche")
            ->setCarYear(2012)
            ->setDriverAge(25)
            ->setPostcode("12345");
        $entityManager->persist($quote);
        $entityManager->flush();

        //fetch quote for its id
        $quoteResult = new QuoteResult()
            ->setQuote($quote)       // the object, not an id
            ->setTariff($tariff)     // the object, not an id
            ->setPrice(30000);
        $entityManager->persist($quoteResult);
        $entityManager->flush();

        //Check How many Contracts Exists Before the request
        $contractsBefore = $entityManager->getRepository(Contract::class)->count([]);

        //Create Contract Request
        $client->request('POST', '/api/contracts', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'quoteResultId' => $quoteResult->getId(),
            'paymentInterval' => 12,
            'firstName' => 'Parag',
            'lastName' => 'Nirwan',
            'phone' => '17635320923',
            'email' => 'pn@mail.com',
        ]));


        $this->assertResponseStatusCodeSame(409);

        //Check how many contracts exists after the request and if they differ test fails.
        $this->assertSame($contractsBefore, $entityManager->getRepository(Contract::class)->count([]));
    }
}
