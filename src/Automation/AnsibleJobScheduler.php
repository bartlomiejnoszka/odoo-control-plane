<?php

namespace App\Automation;

use App\Entity\AnsibleJob;
use App\Entity\AnsiblePlaybook;
use App\Entity\OdooInstance;
use App\Message\RunAnsibleJobMessage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class AnsibleJobScheduler
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MessageBusInterface $messageBus,
    ) {
    }

    public function scheduleForInstance(OdooInstance $instance, string $action, ?string $requestedBy = null): AnsibleJob
    {
        $this->assertActionAllowed($instance, $action);

        $job = $this->createJob($instance, $action, $requestedBy);

        $this->applyTransitionStatus($instance, $action);
        $this->entityManager->flush();

        $this->messageBus->dispatch(new RunAnsibleJobMessage((int) $job->getId()));

        return $job;
    }

    public function retry(AnsibleJob $failedJob, ?string $requestedBy = null): AnsibleJob
    {
        if (AnsibleJob::STATUS_FAILED !== $failedJob->getStatus()) {
            throw new \InvalidArgumentException('Only failed jobs can be retried.');
        }

        $instance = $failedJob->getOdooInstance();
        if (null === $instance) {
            throw new \InvalidArgumentException('Cannot retry a job without an Odoo instance.');
        }

        $job = $this->createJob($instance, $failedJob->getAction(), $requestedBy, $failedJob);

        $this->applyTransitionStatus($instance, $failedJob->getAction());
        $this->entityManager->flush();

        $this->messageBus->dispatch(new RunAnsibleJobMessage((int) $job->getId()));

        return $job;
    }

    private function createJob(
        OdooInstance $instance,
        string $action,
        ?string $requestedBy,
        ?AnsibleJob $retryOf = null,
    ): AnsibleJob {
        $playbook = $this->findOrCreatePlaybook($action);
        $server = $instance->getServer();

        if (null === $server) {
            throw new \InvalidArgumentException('Cannot schedule a job for an instance without a server.');
        }

        $job = (new AnsibleJob())
            ->setOdooInstance($instance)
            ->setServer($server)
            ->setPlaybook($playbook)
            ->setAction($action)
            ->setStatus(AnsibleJob::STATUS_PENDING)
            ->setRequestedBy($requestedBy)
            ->setRetryOf($retryOf);

        $this->entityManager->persist($job);
        $this->entityManager->flush();

        return $job;
    }

    private function findOrCreatePlaybook(string $action): AnsiblePlaybook
    {
        $playbook = $this->entityManager->getRepository(AnsiblePlaybook::class)->findOneBy([
            'action' => $action,
            'enabled' => true,
        ]);

        if ($playbook instanceof AnsiblePlaybook) {
            return $playbook;
        }

        $playbook = (new AnsiblePlaybook())
            ->setName(sprintf('%s Odoo', ucfirst($action)))
            ->setAction($action)
            ->setPath(sprintf('ansible/playbooks/%s_odoo.yml', $action))
            ->setDescription('Auto-created default playbook for the local MVP demo.')
            ->setEnabled(true);

        $this->entityManager->persist($playbook);

        return $playbook;
    }

    private function applyTransitionStatus(OdooInstance $instance, string $action): void
    {
        $status = match ($action) {
            AnsiblePlaybook::ACTION_PROVISION => OdooInstance::STATUS_PROVISIONING,
            AnsiblePlaybook::ACTION_RESTART => OdooInstance::STATUS_RESTARTING,
            AnsiblePlaybook::ACTION_UPDATE => OdooInstance::STATUS_UPDATING,
            default => throw new \InvalidArgumentException(sprintf('Unsupported Ansible action "%s".', $action)),
        };

        $instance->setStatus($status);
    }

    private function assertActionAllowed(OdooInstance $instance, string $action): void
    {
        $allowedStatuses = match ($action) {
            AnsiblePlaybook::ACTION_PROVISION => [
                OdooInstance::STATUS_DRAFT,
                OdooInstance::STATUS_FAILED,
            ],
            AnsiblePlaybook::ACTION_RESTART,
            AnsiblePlaybook::ACTION_UPDATE => [
                OdooInstance::STATUS_RUNNING,
                OdooInstance::STATUS_FAILED,
            ],
            default => throw new \InvalidArgumentException(sprintf('Unsupported Ansible action "%s".', $action)),
        };

        if (!in_array($instance->getStatus(), $allowedStatuses, true)) {
            throw new \InvalidArgumentException(sprintf(
                'Cannot run "%s" while instance "%s" is "%s".',
                $action,
                $instance->getName(),
                $instance->getStatus(),
            ));
        }
    }
}
