<?php

namespace App\DataFixtures;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use App\Entity\Provider;
use App\Entity\Tariff;
use App\Enum\Deductible;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        //Check the file
        $path = __DIR__ . '/tariffs.json';
        if (!file_exists($path)) {
            throw new \InvalidArgumentException(
                'File does not exist, or wrong path',
            );
        }
        $text = file_get_contents($path);
        $providersObject = json_decode($text);
        $providersArray = $providersObject->providers;

        foreach ($providersArray as $provider) {
            $providerObject = new Provider();
            $providerObject->setName($provider->name);
            $manager->persist($providerObject);
            $tariffsArray = $provider->tariffs;

            foreach ($tariffsArray as $tariff) {
                $tariffObject = new Tariff();

                $tariffName = $tariff->name |> trim(...) |> ucfirst(...);
                $tariffObject->setName($tariffName);
                $tariffObject->setBasePrice($tariff->basePrice);
                $tariffObject->setDeductible(
                    Deductible::from($tariff->deductible),
                );
                $tariffObject->setProvider($providerObject);
                $manager->persist($tariffObject);
            }
        }

        $manager->flush();
    }
}
