<?php

namespace App\Automation;

use App\Entity\AnsibleJob;
use App\Entity\AnsiblePlaybook;
use App\Entity\OdooInstance;
use Doctrine\ORM\EntityManagerInterface;

final readonly class AnsibleJobProcessor
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AnsibleRunner $ansibleRunner,
    ) {
    }

    public function process(int $jobId): void
    {
        $job = $this->entityManager->find(AnsibleJob::class, $jobId);

        if (!$job instanceof AnsibleJob) {
            return;
        }

        if (AnsibleJob::STATUS_PENDING !== $job->getStatus()) {
            return;
        }

        $job
            ->setStatus(AnsibleJob::STATUS_RUNNING)
            ->setStartedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        try {
            $result = $this->ansibleRunner->run($job);
        } catch (\Throwable $exception) {
            $result = new AnsibleRunResult(
                1,
                '',
                sprintf("%s: %s\n", $exception::class, $exception->getMessage()),
            );
        }

        $finishedAt = new \DateTimeImmutable();

        $job
            ->setStdoutLog($result->getStdout())
            ->setStderrLog($result->getStderr())
            ->setExitCode($result->getExitCode())
            ->setFinishedAt($finishedAt)
            ->setStatus($result->wasSuccessful() ? AnsibleJob::STATUS_SUCCESS : AnsibleJob::STATUS_FAILED);

        $instance = $job->getOdooInstance();
        if ($instance instanceof OdooInstance) {
            $this->updateInstanceAfterJob($instance, $job, $finishedAt, $result->wasSuccessful());
        }

        $this->entityManager->flush();
    }

    private function updateInstanceAfterJob(
        OdooInstance $instance,
        AnsibleJob $job,
        \DateTimeImmutable $finishedAt,
        bool $successful,
    ): void {
        if (!$successful) {
            $instance->setStatus(OdooInstance::STATUS_FAILED);

            return;
        }

        $instance->setStatus(OdooInstance::STATUS_RUNNING);

        if (AnsiblePlaybook::ACTION_PROVISION === $job->getAction()) {
            $instance->setLastProvisionedAt($finishedAt);
        }

        if (AnsiblePlaybook::ACTION_UPDATE === $job->getAction()) {
            $instance->setLastUpdatedAt($finishedAt);
        }
    }
}
