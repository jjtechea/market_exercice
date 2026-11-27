<?php

namespace App\Tests;

use App\Entity\Annonce;
use App\Entity\User;
use App\Service\MarketplaceService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class MarketplaceServiceTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private MarketplaceService $marketplace;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->createQuery('DELETE FROM App\Entity\Annonce')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\User')->execute();
        $this->marketplace = new MarketplaceService($this->entityManager);
    }

    public function testBuyReturnsAndRemovesTheCheapestEligibleListing(): void
    {
        $this->marketplace->sell('seller-one', 'Table', 3000);
        $cheapest = $this->marketplace->sell('seller-two', 'Table', 2000);
        $this->marketplace->sell('seller-three', 'Table', 4000);
        $cheapestId = $cheapest->getId();

        $bought = $this->marketplace->buy('buyer', 'Table', 3000);

        self::assertTrue($bought);
        self::assertNull($this->entityManager->find(Annonce::class, $cheapestId));
    }

    public function testBuyRejectsOwnListingAndKeepsItForSale(): void
    {
        $listing = $this->marketplace->sell('seller', 'Chair', 1000);

        self::assertFalse($this->marketplace->buy('seller', 'Chair', 1000));
        self::assertNotNull($this->entityManager->find(Annonce::class, $listing->getId()));
    }

    public function testBuyRequiresExactTitleAndAnAffordablePrice(): void
    {
        $listing = $this->marketplace->sell('seller', 'Book', 1000);

        self::assertFalse($this->marketplace->buy('buyer', 'book', 1000));
        self::assertFalse($this->marketplace->buy('buyer', 'Book', 999));
        self::assertNotNull($this->entityManager->find(Annonce::class, $listing->getId()));
    }
}
