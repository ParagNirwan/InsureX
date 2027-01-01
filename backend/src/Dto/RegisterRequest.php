<?php

namespace App\Dto;

use PharIo\Manifest\Email;
use Symfony\Component\Validator\Constraints as Assert;

class RegisterRequest
{
    function __construct(
        #[Assert\NotBlank] #[Assert\Email] public readonly string $email,
        #[Assert\NotBlank] #[Assert\Length(min: 8)]
        public readonly string $password,
        #[Assert\NotBlank] public readonly string $contractNumber,
    ) {}
}
