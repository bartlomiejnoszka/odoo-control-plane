<?php

namespace App\Message;

final readonly class RunAnsibleJobMessage
{
    public function __construct(
        private int $jobId,
    ) {
    }

    public function getJobId(): int
    {
        return $this->jobId;
    }
}
