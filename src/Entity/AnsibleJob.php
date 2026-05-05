<?php

namespace App\Entity;

use App\Repository\AnsibleJobRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AnsibleJobRepository::class)]
#[ORM\HasLifecycleCallbacks]
class AnsibleJob
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_RUNNING,
        self::STATUS_SUCCESS,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'ansibleJobs')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?OdooInstance $odooInstance = null;

    #[ORM\ManyToOne(inversedBy: 'ansibleJobs')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Server $server = null;

    #[ORM\ManyToOne(inversedBy: 'ansibleJobs')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?AnsiblePlaybook $playbook = null;

    #[ORM\Column(length: 40)]
    #[Assert\Choice(choices: AnsiblePlaybook::ACTIONS)]
    private string $action = AnsiblePlaybook::ACTION_PROVISION;

    #[ORM\Column(length: 40)]
    #[Assert\Choice(choices: self::STATUSES)]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private ?string $requestedBy = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $stdoutLog = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $stderrLog = null;

    #[ORM\Column(nullable: true)]
    private ?int $exitCode = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?self $retryOf = null;

    public function __construct()
    {
        $now = new \DateTimeImmutable();

        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function __toString(): string
    {
        $id = $this->id ? sprintf('#%d', $this->id) : 'New job';

        return sprintf('%s %s', $id, $this->action);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOdooInstance(): ?OdooInstance
    {
        return $this->odooInstance;
    }

    public function setOdooInstance(?OdooInstance $odooInstance): self
    {
        $this->odooInstance = $odooInstance;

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

    public function getPlaybook(): ?AnsiblePlaybook
    {
        return $this->playbook;
    }

    public function setPlaybook(?AnsiblePlaybook $playbook): self
    {
        $this->playbook = $playbook;

        return $this;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function setAction(string $action): self
    {
        $this->action = $action;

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

    public function getRequestedBy(): ?string
    {
        return $this->requestedBy;
    }

    public function setRequestedBy(?string $requestedBy): self
    {
        $this->requestedBy = $requestedBy;

        return $this;
    }

    public function getStdoutLog(): ?string
    {
        return $this->stdoutLog;
    }

    public function setStdoutLog(?string $stdoutLog): self
    {
        $this->stdoutLog = $stdoutLog;

        return $this;
    }

    public function getStderrLog(): ?string
    {
        return $this->stderrLog;
    }

    public function setStderrLog(?string $stderrLog): self
    {
        $this->stderrLog = $stderrLog;

        return $this;
    }

    public function getExitCode(): ?int
    {
        return $this->exitCode;
    }

    public function setExitCode(?int $exitCode): self
    {
        $this->exitCode = $exitCode;

        return $this;
    }

    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function setStartedAt(?\DateTimeImmutable $startedAt): self
    {
        $this->startedAt = $startedAt;

        return $this;
    }

    public function getFinishedAt(): ?\DateTimeImmutable
    {
        return $this->finishedAt;
    }

    public function setFinishedAt(?\DateTimeImmutable $finishedAt): self
    {
        $this->finishedAt = $finishedAt;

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

    public function getRetryOf(): ?self
    {
        return $this->retryOf;
    }

    public function setRetryOf(?self $retryOf): self
    {
        $this->retryOf = $retryOf;

        return $this;
    }

    #[ORM\PreUpdate]
    public function refreshUpdatedAt(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
