<?php

namespace App\Tests\Controller;

use App\Dto\QuoteRequest;
use App\Enum\Deductible;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class QuoteControllerTest extends WebTestCase
{
    public function testCreateQuoteWithInvalidAge(): void
    {

        $client = static::createClient();
        $client->request('POST', '/api/quotes',[], [], ['CONTENT_TYPE' => 'application/json'], json_encode($payload = [
            'carBrand' => 'Porsche',
            'carYear' => 2015,
            'driverAge' => 16,
            'postcode' => '76829',
            'deductible' => 1000,
        ]));
        $this->assertResponseStatusCodeSame(422);

    }

    public function testCreateQuoteWithValidAge(): void
    {

        $client = static::createClient();
        $client->request('POST', '/api/quotes',[], [], ['CONTENT_TYPE' => 'application/json'], json_encode($payload = [
            'carBrand' => 'Porsche',
            'carYear' => 2015,
            'driverAge' => 24,
            'postcode' => '76829',
            'deductible' => 1000,
        ]));
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');

    }
}
