<?php

namespace App\Entity;

use App\Repository\ProviderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProviderRepository::class)]
class Provider
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $name = null;

    /**
     * @var Collection<int, Tariff>
     */
    #[ORM\OneToMany(targetEntity: Tariff::class, mappedBy: 'provider')]
    private Collection $tariffs;

    public function __construct()
    {
        $this->tariffs = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @return Collection<int, Tariff>
     */
    public function getTariffs(): Collection
    {
        return $this->tariffs;
    }

    public function addTariff(Tariff $tariff): static
    {
        if (!$this->tariffs->contains($tariff)) {
            $this->tariffs->add($tariff);
            $tariff->setProvider($this);
        }

        return $this;
    }

    public function removeTariff(Tariff $tariff): static
    {
        if ($this->tariffs->removeElement($tariff)) {
            // set the owning side to null (unless already changed)
            if ($tariff->getProvider() === $this) {
                $tariff->setProvider(null);
            }
        }

        return $this;
    }
}
