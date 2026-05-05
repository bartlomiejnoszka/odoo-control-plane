<?php

namespace App\Entity;

use App\Repository\ServerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ServerRepository::class)]
#[ORM\Table(name: 'managed_server')]
#[ORM\HasLifecycleCallbacks]
class Server
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_MAINTENANCE = 'maintenance';
    public const STATUS_UNREACHABLE = 'unreachable';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_MAINTENANCE,
        self::STATUS_UNREACHABLE,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private string $name = '';

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $hostname = '';

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $sshHost = '';

    #[ORM\Column]
    #[Assert\Positive]
    private int $sshPort = 22;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    private string $sshUser = 'deploy';

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $sshKeyPath = '~/.ssh/id_rsa';

    #[ORM\Column(length: 80, nullable: true)]
    #[Assert\Length(max: 80)]
    private ?string $region = null;

    #[ORM\Column(length: 80, nullable: true)]
    #[Assert\Length(max: 80)]
    private ?string $role = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $cpuCores = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $memoryMb = null;

    #[ORM\Column(length: 40)]
    #[Assert\Choice(choices: self::STATUSES)]
    private string $status = self::STATUS_ACTIVE;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    /**
     * @var Collection<int, OdooInstance>
     */
    #[ORM\OneToMany(mappedBy: 'server', targetEntity: OdooInstance::class, orphanRemoval: false)]
    private Collection $odooInstances;

    /**
     * @var Collection<int, AnsibleJob>
     */
    #[ORM\OneToMany(mappedBy: 'server', targetEntity: AnsibleJob::class, orphanRemoval: false)]
    private Collection $ansibleJobs;

    public function __construct()
    {
        $now = new \DateTimeImmutable();

        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->odooInstances = new ArrayCollection();
        $this->ansibleJobs = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->name ?: 'New server';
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

    public function getHostname(): string
    {
        return $this->hostname;
    }

    public function setHostname(string $hostname): self
    {
        $this->hostname = $hostname;

        return $this;
    }

    public function getSshHost(): string
    {
        return $this->sshHost;
    }

    public function setSshHost(string $sshHost): self
    {
        $this->sshHost = $sshHost;

        return $this;
    }

    public function getSshPort(): int
    {
        return $this->sshPort;
    }

    public function setSshPort(int $sshPort): self
    {
        $this->sshPort = $sshPort;

        return $this;
    }

    public function getSshUser(): string
    {
        return $this->sshUser;
    }

    public function setSshUser(string $sshUser): self
    {
        $this->sshUser = $sshUser;

        return $this;
    }

    public function getSshKeyPath(): string
    {
        return $this->sshKeyPath;
    }

    public function setSshKeyPath(string $sshKeyPath): self
    {
        $this->sshKeyPath = $sshKeyPath;

        return $this;
    }

    public function getRegion(): ?string
    {
        return $this->region;
    }

    public function setRegion(?string $region): self
    {
        $this->region = $region;

        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(?string $role): self
    {
        $this->role = $role;

        return $this;
    }

    public function getCpuCores(): ?int
    {
        return $this->cpuCores;
    }

    public function setCpuCores(?int $cpuCores): self
    {
        $this->cpuCores = $cpuCores;

        return $this;
    }

    public function getMemoryMb(): ?int
    {
        return $this->memoryMb;
    }

    public function setMemoryMb(?int $memoryMb): self
    {
        $this->memoryMb = $memoryMb;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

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
            $odooInstance->setServer($this);
        }

        return $this;
    }

    public function removeOdooInstance(OdooInstance $odooInstance): self
    {
        if ($this->odooInstances->removeElement($odooInstance) && $odooInstance->getServer() === $this) {
            $odooInstance->setServer(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, AnsibleJob>
     */
    public function getAnsibleJobs(): Collection
    {
        return $this->ansibleJobs;
    }

    #[ORM\PreUpdate]
    public function refreshUpdatedAt(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
