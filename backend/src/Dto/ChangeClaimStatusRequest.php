<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ChangeClaimStatusRequest
{
    public function __construct(
        #[Assert\Choice(choices: ["Rejected", "Accepted", "In Progress"])]
        public readonly string $updateStatusTo,
    )
    {

    }
}
