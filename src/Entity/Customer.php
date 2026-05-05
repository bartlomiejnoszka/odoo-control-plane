<?php

namespace App\Entity;

use App\Repository\CustomerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CustomerRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Customer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 160)]
    private string $name = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private string $contactEmail = '';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    /**
     * @var Collection<int, OdooInstance>
     */
    #[ORM\OneToMany(mappedBy: 'customer', targetEntity: OdooInstance::class, orphanRemoval: false)]
    private Collection $odooInstances;

    public function __construct()
    {
        $now = new \DateTimeImmutable();

        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->odooInstances = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->name ?: 'New customer';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getContactEmail(): string
    {
        return $this->contactEmail;
    }

    public function setContactEmail(string $contactEmail): self
    {
        $this->contactEmail = $contactEmail;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return Collection<int, OdooInstance>
     */
    public function getOdooInstances(): Collection
    {
        return $this->odooInstances;
    }

    public function addOdooInstance(OdooInstance $odooInstance): self
    {
        if (!$this->odooInstances->contains($odooInstance)) {
            $this->odooInstances->add($odooInstance);
            $odooInstance->setCustomer($this);
        }

        return $this;
    }

    public function removeOdooInstance(OdooInstance $odooInstance): self
    {
        if ($this->odooInstances->removeElement($odooInstance) && $odooInstance->getCustomer() === $this) {
            $odooInstance->setCustomer(null);
        }

        return $this;
    }

    #[ORM\PreUpdate]
    public function refreshUpdatedAt(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
