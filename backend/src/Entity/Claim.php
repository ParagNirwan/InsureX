<?php

namespace App\Entity;

use App\Enum\ClaimStatus;
use App\Enum\DamageType;
use App\Repository\ClaimRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ClaimRepository::class)]
class Claim
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'claims')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Contract $contract = null;

    #[ORM\Column(enumType: DamageType::class)]
    private ?DamageType $damageType = null;

    #[ORM\Column(enumType: ClaimStatus::class)]
    private ?ClaimStatus $status = null;

    #[ORM\Column(type: Types::INTEGER)]
    private ?int $claimedAmountCents = null;

    #[ORM\Column(nullable: true)]
    private ?int $payoutCents = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?DateTimeImmutable $damageDate = null;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?DateTimeImmutable $createdAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContract(): ?Contract
    {
        return $this->contract;
    }

    public function setContract(?Contract $contract): static
    {
        $this->contract = $contract;

        return $this;
    }

    public function getDamageType(): ?DamageType
    {
        return $this->damageType;
    }

    public function setDamageType(DamageType $damageType): static
    {
        $this->damageType = $damageType;

        return $this;
    }

    public function getStatus(): ?ClaimStatus
    {
        return $this->status;
    }

    public function setStatus(ClaimStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getClaimedAmountCents(): ?int
    {
        return $this->claimedAmountCents;
    }

    public function setClaimedAmountCents(int $claimedAmountCents): static
    {
        $this->claimedAmountCents = $claimedAmountCents;

        return $this;
    }

    public function getPayoutCents(): ?int
    {
        return $this->payoutCents;
    }

    public function setPayoutCents(?int $payoutCents): static
    {
        $this->payoutCents = $payoutCents;

        return $this;
    }

    public function getDamageDate(): ?DateTimeImmutable
    {
        return $this->damageDate;
    }

    public function setDamageDate(DateTimeImmutable $damageDate): static
    {
        $this->damageDate = $damageDate;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
