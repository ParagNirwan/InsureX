<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TariffControllerTest extends WebTestCase
{
    public function testListReturnsTariffsAsJSON(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/tariffs');
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertNotEmpty($data);
    }
}
