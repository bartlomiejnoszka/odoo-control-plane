<?php

namespace App\Automation;

use App\Domain\OdooInstanceDomainResolver;
use App\Entity\AnsibleJob;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

final readonly class AnsibleRunner
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
        #[Autowire('%env(ANSIBLE_RUNNER_MODE)%')]
        private string $runnerMode,
        private OdooInstanceDomainResolver $domainResolver,
    ) {
    }

    public function run(AnsibleJob $job): AnsibleRunResult
    {
        if ('process' !== $this->runnerMode) {
            return $this->simulate($job);
        }

        $playbookPath = $this->resolvePlaybookPath($job);
        if (!is_file($playbookPath)) {
            return new AnsibleRunResult(
                1,
                '',
                sprintf("Playbook does not exist: %s\n", $playbookPath),
            );
        }

        $ansiblePlaybook = (new ExecutableFinder())->find('ansible-playbook');
        if (null === $ansiblePlaybook) {
            return new AnsibleRunResult(
                1,
                '',
                "ansible-playbook executable was not found in PATH.\n",
            );
        }

        $process = new Process([
            $ansiblePlaybook,
            '-i',
            'localhost,',
            '-c',
            'local',
            $playbookPath,
            '--extra-vars',
            json_encode($this->buildExtraVars($job), JSON_THROW_ON_ERROR),
        ], $this->projectDir);
        $process->setTimeout(600);
        $process->setEnv(['ANSIBLE_FORCE_COLOR' => '0']);

        try {
            $process->run();
        } catch (ProcessStartFailedException $exception) {
            return new AnsibleRunResult(1, '', $exception->getMessage()."\n");
        }

        return new AnsibleRunResult(
            $process->getExitCode() ?? 1,
            $process->getOutput(),
            $process->getErrorOutput(),
        );
    }

    private function simulate(AnsibleJob $job): AnsibleRunResult
    {
        $instance = $job->getOdooInstance();
        $server = $job->getServer();
        $playbook = $job->getPlaybook();

        $lines = [
            'SIMULATED ANSIBLE RUN',
            sprintf('Action: %s', $job->getAction()),
            sprintf('Playbook: %s', $playbook?->getPath() ?? 'n/a'),
            sprintf('Instance: %s', $instance?->getName() ?? 'n/a'),
            sprintf('Domain: %s', null !== $instance ? $this->domainResolver->buildDomain($instance) : 'n/a'),
            sprintf('Server: %s', $server?->getHostname() ?? 'n/a'),
            sprintf('Compose project: %s', $instance?->getComposeProjectName() ?? 'n/a'),
            sprintf('Container: %s', $instance?->getContainerName() ?? 'n/a'),
            '',
            'This is local demo mode. Set ANSIBLE_RUNNER_MODE=process to execute ansible-playbook.',
        ];

        return new AnsibleRunResult(0, implode("\n", $lines)."\n");
    }

    private function resolvePlaybookPath(AnsibleJob $job): string
    {
        $path = $job->getPlaybook()?->getPath() ?? '';

        if (str_starts_with($path, '/')) {
            return $path;
        }

        return $this->projectDir.'/'.$path;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildExtraVars(AnsibleJob $job): array
    {
        $instance = $job->getOdooInstance();
        $server = $job->getServer();

        return [
            'action' => $job->getAction(),
            'odoo_instance' => [
                'id' => $instance?->getId(),
                'name' => $instance?->getName(),
                'subdomain' => $instance?->getSubdomain(),
                'domain' => null !== $instance ? $this->domainResolver->buildDomain($instance) : null,
                'odoo_version' => $instance?->getOdooVersion(),
                'database_name' => $instance?->getDatabaseName(),
                'admin_email' => $instance?->getAdminEmail(),
                'compose_project_name' => $instance?->getComposeProjectName(),
                'container_name' => $instance?->getContainerName(),
            ],
            'server' => [
                'id' => $server?->getId(),
                'hostname' => $server?->getHostname(),
                'ssh_host' => $server?->getSshHost(),
                'ssh_port' => $server?->getSshPort(),
                'ssh_user' => $server?->getSshUser(),
                'ssh_key_path' => $server?->getSshKeyPath(),
            ],
        ];
    }
}
