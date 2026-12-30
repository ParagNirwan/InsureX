<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

use DateTimeImmutable;

final class CreateClaimRequest
{

    public function __construct(
        #[Assert\NotBlank]
        public string            $contractNumber,
        #[Assert\Choice(choices: ["Fire", "Water", "Storm", "Burglary"])]
        public string            $damageType,
        #[Assert\Positive]
        public int               $claimedAmountCents,
        #[Assert\LessThanOrEqual('today')]
        public DateTimeImmutable $damageDate,
        #[Assert\Length(max: 200)]
        public ?string           $description,

    )
    {
    }

}
