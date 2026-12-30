<?php

namespace App\Entity;

use App\Enum\PaymentInterval;
use App\Enum\Status;
use App\Repository\ContractRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints\Unique;

#[ORM\Entity(repositoryClass: ContractRepository::class)]
class Contract
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, unique: true)]
    private ?string $ContractNumber = null;

    #[ORM\Column(type: Types::INTEGER)]
    private ?int $yearlyPremium = null;

    #[ORM\Column(enumType: PaymentInterval::class)]
    private ?PaymentInterval $PaymentInterval = null;

    #[ORM\Column(enumType: Status::class)]
    private ?Status $Status = null;

    #[ORM\ManyToOne(inversedBy: 'Contract')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Customer $customer = null;

    /**
     * @var Collection<int, Installment>
     */
    #[ORM\OneToMany(targetEntity: Installment::class, mappedBy: 'Contract')]
    private Collection $Installment;

    #[ORM\ManyToOne(inversedBy: 'contracts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Tariff $Tariff = null;

    #[ORM\Column]
    private ?\DateTime $createdAt = null;

    /**
     * @var Collection<int, Claim>
     */
    #[ORM\OneToMany(targetEntity: Claim::class, mappedBy: 'contract')]
    private Collection $claims;

    public function __construct()
    {
        $this->Installment = new ArrayCollection();
        $this->claims = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContractNumber(): ?string
    {
        return $this->ContractNumber;
    }

    public function setContractNumber(string $ContractNumber): static
    {
        $this->ContractNumber = $ContractNumber;

        return $this;
    }

    public function getYearlyPremium(): ?int
    {
        return $this->yearlyPremium;
    }

    public function setYearlyPremium(int $yearlyPremium): static
    {
        $this->yearlyPremium = $yearlyPremium;

        return $this;
    }

    public function getPaymentInterval(): ?PaymentInterval
    {
        return $this->PaymentInterval;
    }

    public function setPaymentInterval(PaymentInterval $PaymentInterval): static
    {
        $this->PaymentInterval = $PaymentInterval;

        return $this;
    }

    public function getStatus(): ?Status
    {
        return $this->Status;
    }

    public function setStatus(Status $Status): static
    {
        $this->Status = $Status;

        return $this;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): static
    {
        $this->customer = $customer;

        return $this;
    }

    /**
     * @return Collection<int, Installment>
     */
    public function getInstallment(): Collection
    {
        return $this->Installment;
    }

    public function addInstallment(Installment $installment): static
    {
        if (!$this->Installment->contains($installment)) {
            $this->Installment->add($installment);
            $installment->setContract($this);
        }

        return $this;
    }

    public function removeInstallment(Installment $installment): static
    {
        if ($this->Installment->removeElement($installment)) {
            // set the owning side to null (unless already changed)
            if ($installment->getContract() === $this) {
                $installment->setContract(null);
            }
        }

        return $this;
    }

    public function getTariff(): ?Tariff
    {
        return $this->Tariff;
    }

    public function setTariff(?Tariff $Tariff): static
    {
        $this->Tariff = $Tariff;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTime $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * @return Collection<int, Claim>
     */
    public function getClaims(): Collection
    {
        return $this->claims;
    }

    public function addClaim(Claim $claim): static
    {
        if (!$this->claims->contains($claim)) {
            $this->claims->add($claim);
            $claim->setContract($this);
        }

        return $this;
    }

    public function removeClaim(Claim $claim): static
    {
        if ($this->claims->removeElement($claim)) {
            // set the owning side to null (unless already changed)
            if ($claim->getContract() === $this) {
                $claim->setContract(null);
            }
        }

        return $this;
    }
}
