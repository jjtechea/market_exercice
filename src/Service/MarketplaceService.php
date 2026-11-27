<?php

namespace App\Service;

use App\Entity\Annonce;
use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class MarketplaceService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function getAnnonces(): array
    {
        $annonces = $this->entityManager->getRepository(Annonce::class)
            ->createQueryBuilder('annonce')
            ->innerJoin('annonce.seller', 'seller')
            ->select('annonce.title', 'annonce.minPrice', 'seller.login AS sellerLogin')
            ->orderBy('annonce.id', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return $annonces;
    }

    public function sell(string $userLogin, string $itemTitle, int $minPrice): Annonce
    {
        $userRepository = $this->entityManager->getRepository(User::class);
        $seller = $userRepository->findOneBy(['login' => $userLogin]);

        if ($seller === null) {
            $seller = (new User())->setLogin($userLogin);
            $this->entityManager->persist($seller);
        }

        $annonce = (new Annonce())
            ->setTitle($itemTitle)
            ->setMinPrice($minPrice)
            ->setSeller($seller);

        $this->entityManager->persist($annonce);
        $this->entityManager->flush();

        return $annonce;
    }

    public function buy(string $userLogin, string $itemTitle, int $maxPrice): bool
    {
        return $this->entityManager->wrapInTransaction(function () use ($userLogin, $itemTitle, $maxPrice): bool {
            $query = $this->entityManager->getRepository(Annonce::class)
                ->createQueryBuilder('annonce')
                ->innerJoin('annonce.seller', 'seller')
                ->andWhere('annonce.title = :title')
                ->andWhere('annonce.minPrice <= :maxPrice')
                ->andWhere('seller.login <> :buyerLogin')
                ->setParameter('title', $itemTitle)
                ->setParameter('maxPrice', $maxPrice)
                ->setParameter('buyerLogin', $userLogin)
                ->orderBy('annonce.minPrice', 'ASC')
                ->addOrderBy('annonce.id', 'ASC')
                ->setMaxResults(1)
                ->getQuery();

            $query->setLockMode(LockMode::PESSIMISTIC_WRITE);
            $annonce = $query->getOneOrNullResult();

            if ($annonce === null) {
                return false;
            }

            $this->entityManager->remove($annonce);

            return true;
        });
    }
}
