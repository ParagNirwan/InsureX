<?php

namespace App\Entity;

use App\Enum\Deductible;
use App\Repository\QuoteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: QuoteRepository::class)]
class Quote
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 25)]
    private ?string $carBrand = null;

    #[ORM\Column]
    private ?int $carYear = null;

    #[ORM\Column]
    private ?int $driverAge = null;

    #[ORM\Column(length: 5)]
    private ?string $postcode = null;

    #[ORM\Column(enumType: Deductible::class)]
    private ?Deductible $deductible = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCarBrand(): ?string
    {
        return $this->carBrand;
    }

    public function setCarBrand(string $carBrand): static
    {
        $this->carBrand = $carBrand;

        return $this;
    }

    public function getCarYear(): ?int
    {
        return $this->carYear;
    }

    public function setCarYear(int $carYear): static
    {
        $this->carYear = $carYear;

        return $this;
    }

    public function getDriverAge(): ?int
    {
        return $this->driverAge;
    }

    public function setDriverAge(int $driverAge): static
    {
        $this->driverAge = $driverAge;

        return $this;
    }

    public function getPostcode(): ?string
    {
        return $this->postcode;
    }

    public function setPostcode(string $postcode): static
    {
        $this->postcode = $postcode;

        return $this;
    }

    public function getDeductible(): ?Deductible
    {
        return $this->deductible;
    }

    public function setDeductible(Deductible $deductible): static
    {
        $this->deductible = $deductible;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
