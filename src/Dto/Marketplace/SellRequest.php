<?php

namespace App\Dto\Marketplace;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SellRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $userLogin,
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $itemTitle,
        #[Assert\PositiveOrZero]
        public int $minPrice,
    ) {
    }
}
