<?php
namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;
use App\Enum\Deductible;
final class QuoteRequest
{
    public function __construct(
        #[Assert\NotBlank] #[Assert\Length(max: 25)]
        public readonly string $carBrand,
        #[Assert\Range(min: 1920, max: 2027)] public readonly int $carYear,
        #[Assert\Range(min: 17, max: 99)] public readonly int $driverAge,
        #[Assert\NotBlank] #[Assert\Regex(pattern: '/^\d{5}$/')]
        public readonly string $postcode,
        public readonly Deductible $deductible,
    ) {}
}
