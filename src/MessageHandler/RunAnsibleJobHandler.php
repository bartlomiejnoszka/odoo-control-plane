<?php

namespace App\MessageHandler;

use App\Automation\AnsibleJobProcessor;
use App\Message\RunAnsibleJobMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class RunAnsibleJobHandler
{
    public function __construct(
        private AnsibleJobProcessor $ansibleJobProcessor,
    ) {
    }

    public function __invoke(RunAnsibleJobMessage $message): void
    {
        $this->ansibleJobProcessor->process($message->getJobId());
    }
}
