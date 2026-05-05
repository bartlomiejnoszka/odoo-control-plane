<?php

namespace App\Automation;

final readonly class AnsibleRunResult
{
    public function __construct(
        private int $exitCode,
        private string $stdout,
        private string $stderr = '',
    ) {
    }

    public function getExitCode(): int
    {
        return $this->exitCode;
    }

    public function getStdout(): string
    {
        return $this->stdout;
    }

    public function getStderr(): string
    {
        return $this->stderr;
    }

    public function wasSuccessful(): bool
    {
        return 0 === $this->exitCode;
    }
}
