<?php

namespace App\Controller;

use App\Dto\Marketplace\BuyRequest;
use App\Dto\Marketplace\SellRequest;
use App\Service\MarketplaceService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/marketplace', name: 'api_marketplace_')]
final class MarketplaceController extends AbstractController
{
    #[Route('/sell', name: 'sell', methods: ['POST'])]
    public function sell(
        #[MapRequestPayload] SellRequest $request,
        MarketplaceService $marketplace,
    ): JsonResponse {
        $annonce = $marketplace->sell($request->userLogin, $request->itemTitle, $request->minPrice);

        return $this->json([
            'id' => $annonce->getId(),
            'itemTitle' => $annonce->getTitle(),
            'minPrice' => $annonce->getMinPrice(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/annonces', name: 'annonces', methods: ['GET'])]
    public function annonces(
        MarketplaceService $marketplace,
    ): JsonResponse {
        $annonces = $marketplace->getAnnonces();

        return $this->json($annonces);
    }

    #[Route('/buy', name: 'buy', methods: ['POST'])]
    public function buy(
        #[MapRequestPayload] BuyRequest $request,
        MarketplaceService $marketplace,
    ): JsonResponse {
        $success = $marketplace->buy($request->userLogin, $request->itemTitle, $request->maxPrice);

        return $this->json(
            ['success' => $success],
            $success ? Response::HTTP_OK : Response::HTTP_CONFLICT,
        );
    }
}
