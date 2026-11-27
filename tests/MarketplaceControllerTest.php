<?php

namespace App\Tests;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class MarketplaceControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\Entity\Annonce')->execute();
        $entityManager->createQuery('DELETE FROM App\Entity\User')->execute();

        self::ensureKernelShutdown();
    }

    public function testSellAndBuyEndpoints(): void
    {
        $client = static::createClient();

        $client->request(
            'POST',
            '/api/marketplace/sell',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'userLogin' => 'seller',
                'itemTitle' => 'Bicycle',
                'minPrice' => 100,
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(201);
        $sellResponse = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('Bicycle', $sellResponse['itemTitle']);

        $client->request(
            'POST',
            '/api/marketplace/buy',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'userLogin' => 'seller',
                'itemTitle' => 'Bicycle',
                'maxPrice' => 100,
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(409);

        $client->request(
            'POST',
            '/api/marketplace/buy',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'userLogin' => 'buyer',
                'itemTitle' => 'Bicycle',
                'maxPrice' => 100,
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful();
        self::assertSame(
            ['success' => true],
            json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }
}
