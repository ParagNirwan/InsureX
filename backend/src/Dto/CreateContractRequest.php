<?php
namespace App\Dto;
use Symfony\Component\Validator\Constraints as Assert;
final class CreateContractRequest{
    public function __construct(
        #[Assert\NotBlank] #[Assert\Length(max: 25)]
        public readonly string $firstName,
        #[Assert\Length(max: 25)]
        public readonly ?string $lastName,
        #[Assert\NotBlank] #[Assert\Length(max: 11)]
        public readonly string $phone,
        #[Assert\Length(max: 25)] #[Assert\Email]
        public readonly ?string $email,
        #[Assert\Positive]
        public readonly int $quoteResultId,
        #[Assert\Choice(choices: [12, 4, 1])]
        public readonly int $paymentInterval
    ){}
}
