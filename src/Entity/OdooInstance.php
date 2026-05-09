<?php

namespace App\Entity;

use App\Repository\OdooInstanceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OdooInstanceRepository::class)]
#[ORM\HasLifecycleCallbacks]
class OdooInstance
{
    public const string STATUS_DRAFT = 'draft';
    public const string STATUS_PROVISIONING = 'provisioning';
    public const string STATUS_RUNNING = 'running';
    public const string STATUS_RESTARTING = 'restarting';
    public const string STATUS_UPDATING = 'updating';
    public const string STATUS_FAILED = 'failed';
    public const string STATUS_STOPPED = 'stopped';

    public const array STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PROVISIONING,
        self::STATUS_RUNNING,
        self::STATUS_RESTARTING,
        self::STATUS_UPDATING,
        self::STATUS_FAILED,
        self::STATUS_STOPPED,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'odooInstances')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Customer $customer = null;

    #[ORM\ManyToOne(inversedBy: 'odooInstances')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Server $server = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private string $name = '';

    #[ORM\Column(length: 63)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 63)]
    #[Assert\Regex(
        pattern: '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/',
        message: 'Use only a single DNS label, such as "acme" or "retail-staging".',
    )]
    private string $subdomain = '';

    #[ORM\Column(length: 40)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 40)]
    private string $odooVersion = '17.0';

    #[ORM\Column(length: 40)]
    #[Assert\Choice(choices: self::STATUSES)]
    private string $status = self::STATUS_DRAFT;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private string $databaseName = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private string $adminEmail = '';

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private string $composeProjectName = '';

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private string $containerName = '';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastProvisionedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastUpdatedAt = null;

    /**
     * @var Collection<int, AnsibleJob>
     */
    #[ORM\OneToMany(mappedBy: 'odooInstance', targetEntity: AnsibleJob::class, orphanRemoval: false)]
    private Collection $ansibleJobs;

    public function __construct()
    {
        $now = new \DateTimeImmutable();

        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->ansibleJobs = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->name ?: 'New Odoo instance';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): self
    {
        $this->customer = $customer;

        return $this;
    }

    public function getServer(): ?Server
    {
        return $this->server;
    }

    public function setServer(?Server $server): self
    {
        $this->server = $server;

        return $this;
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

    public function getSubdomain(): string
    {
        return $this->subdomain;
    }

    public function setSubdomain(string $subdomain): self
    {
        $subdomain = strtolower(trim($subdomain));
        $subdomain = preg_replace('#^https?://#', '', $subdomain) ?? $subdomain;
        $subdomain = trim($subdomain, " \t\n\r\0\x0B./");

        $this->subdomain = explode('.', $subdomain, 2)[0];

        return $this;
    }

    public function getOdooVersion(): string
    {
        return $this->odooVersion;
    }

    public function setOdooVersion(string $odooVersion): self
    {
        $this->odooVersion = $odooVersion;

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

    public function getDatabaseName(): string
    {
        return $this->databaseName;
    }

    public function setDatabaseName(string $databaseName): self
    {
        $this->databaseName = $databaseName;

        return $this;
    }

    public function getAdminEmail(): string
    {
        return $this->adminEmail;
    }

    public function setAdminEmail(string $adminEmail): self
    {
        $this->adminEmail = $adminEmail;

        return $this;
    }

    public function getComposeProjectName(): string
    {
        return $this->composeProjectName;
    }

    public function setComposeProjectName(string $composeProjectName): self
    {
        $this->composeProjectName = $composeProjectName;

        return $this;
    }

    public function getContainerName(): string
    {
        return $this->containerName;
    }

    public function setContainerName(string $containerName): self
    {
        $this->containerName = $containerName;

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

    public function getLastProvisionedAt(): ?\DateTimeImmutable
    {
        return $this->lastProvisionedAt;
    }

    public function setLastProvisionedAt(?\DateTimeImmutable $lastProvisionedAt): self
    {
        $this->lastProvisionedAt = $lastProvisionedAt;

        return $this;
    }

    public function getLastUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->lastUpdatedAt;
    }

    public function setLastUpdatedAt(?\DateTimeImmutable $lastUpdatedAt): self
    {
        $this->lastUpdatedAt = $lastUpdatedAt;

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
