<?php

namespace App\Command;

use App\Entity\AnsibleJob;
use App\Entity\AnsiblePlaybook;
use App\Entity\Customer;
use App\Entity\OdooInstance;
use App\Entity\Server;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:demo:seed',
    description: 'Create idempotent demo data for the Odoo control plane interview demo.',
)]
final class SeedDemoDataCommand extends Command
{
    private const REQUESTED_BY = 'seed@example.com';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $playbooks = $this->seedPlaybooks();
        $customers = $this->seedCustomers();
        $servers = $this->seedServers();

        $this->entityManager->flush();

        $instances = $this->seedInstances($customers, $servers);

        $this->entityManager->flush();

        $this->seedJobs($instances, $servers, $playbooks);

        $this->entityManager->flush();

        $io->success('Demo data is ready. Open /admin and use admin@example.com / admin.');
        $io->listing([
            'Draft instance: Retail Staging can be provisioned.',
            'Running instance: Acme Production can be restarted or updated.',
            'Failed instance: Acme Failed Upgrade has a failed job that can be retried.',
        ]);

        return Command::SUCCESS;
    }

    /**
     * @return array<string, AnsiblePlaybook>
     */
    private function seedPlaybooks(): array
    {
        return [
            AnsiblePlaybook::ACTION_PROVISION => $this->upsertPlaybook(
                AnsiblePlaybook::ACTION_PROVISION,
                'Provision Odoo',
                'ansible/playbooks/provision_odoo.yml',
                'Creates a local Docker Compose project for an Odoo instance.',
            ),
            AnsiblePlaybook::ACTION_RESTART => $this->upsertPlaybook(
                AnsiblePlaybook::ACTION_RESTART,
                'Restart Odoo',
                'ansible/playbooks/restart_odoo.yml',
                'Restarts the Docker Compose project for an existing Odoo instance.',
            ),
            AnsiblePlaybook::ACTION_UPDATE => $this->upsertPlaybook(
                AnsiblePlaybook::ACTION_UPDATE,
                'Update Odoo',
                'ansible/playbooks/update_odoo.yml',
                'Pulls configured images and applies the Docker Compose project again.',
            ),
        ];
    }

    private function upsertPlaybook(string $action, string $name, string $path, string $description): AnsiblePlaybook
    {
        $playbook = $this->entityManager
            ->getRepository(AnsiblePlaybook::class)
            ->findOneBy(['action' => $action])
            ?? new AnsiblePlaybook();

        $playbook
            ->setAction($action)
            ->setName($name)
            ->setPath($path)
            ->setDescription($description)
            ->setEnabled(true);

        $this->entityManager->persist($playbook);

        return $playbook;
    }

    /**
     * @return array<string, Customer>
     */
    private function seedCustomers(): array
    {
        return [
            'acme' => $this->upsertCustomer('Acme Manufacturing', 'it-ops@acme.example'),
            'retail' => $this->upsertCustomer('Brussels Retail Group', 'platform@brussels-retail.example'),
        ];
    }

    private function upsertCustomer(string $name, string $contactEmail): Customer
    {
        $customer = $this->entityManager
            ->getRepository(Customer::class)
            ->findOneBy(['name' => $name])
            ?? new Customer();

        $customer
            ->setName($name)
            ->setContactEmail($contactEmail);

        $this->entityManager->persist($customer);

        return $customer;
    }

    /**
     * @return array<string, Server>
     */
    private function seedServers(): array
    {
        return [
            'local' => $this->upsertServer(
                'Local Demo Host',
                'local-demo-01',
                '127.0.0.1',
                'deploy',
                Server::STATUS_ACTIVE,
                'local',
                'demo',
                4,
                8192,
            ),
            'edge' => $this->upsertServer(
                'Brussels Edge Host',
                'bru-edge-01',
                '192.0.2.20',
                'deploy',
                Server::STATUS_MAINTENANCE,
                'eu-west',
                'edge',
                8,
                16384,
            ),
        ];
    }

    private function upsertServer(
        string $name,
        string $hostname,
        string $sshHost,
        string $sshUser,
        string $status,
        string $region,
        string $role,
        int $cpuCores,
        int $memoryMb,
    ): Server {
        $server = $this->entityManager
            ->getRepository(Server::class)
            ->findOneBy(['hostname' => $hostname])
            ?? new Server();

        $server
            ->setName($name)
            ->setHostname($hostname)
            ->setSshHost($sshHost)
            ->setSshPort(22)
            ->setSshUser($sshUser)
            ->setSshKeyPath('~/.ssh/id_rsa')
            ->setStatus($status)
            ->setRegion($region)
            ->setRole($role)
            ->setCpuCores($cpuCores)
            ->setMemoryMb($memoryMb);

        $this->entityManager->persist($server);

        return $server;
    }

    /**
     * @param array<string, Customer> $customers
     * @param array<string, Server>   $servers
     *
     * @return array<string, OdooInstance>
     */
    private function seedInstances(array $customers, array $servers): array
    {
        return [
            'acme_prod' => $this->upsertInstance(
                'Acme Production',
                $customers['acme'],
                $servers['local'],
                'acme.localhost',
                '17.0',
                OdooInstance::STATUS_RUNNING,
                'acme_prod',
                'admin@acme.example',
                'acme-production',
                'acme-production-odoo',
                provisioned: true,
            ),
            'retail_staging' => $this->upsertInstance(
                'Retail Staging',
                $customers['retail'],
                $servers['local'],
                'retail-staging.localhost',
                '17.0',
                OdooInstance::STATUS_DRAFT,
                'retail_staging',
                'admin@brussels-retail.example',
                'retail-staging',
                'retail-staging-odoo',
            ),
            'acme_failed' => $this->upsertInstance(
                'Acme Failed Upgrade',
                $customers['acme'],
                $servers['edge'],
                'upgrade-acme.localhost',
                '18.0',
                OdooInstance::STATUS_FAILED,
                'acme_upgrade',
                'admin@acme.example',
                'acme-failed-upgrade',
                'acme-failed-upgrade-odoo',
                provisioned: true,
            ),
        ];
    }

    private function upsertInstance(
        string $name,
        Customer $customer,
        Server $server,
        string $domain,
        string $odooVersion,
        string $status,
        string $databaseName,
        string $adminEmail,
        string $composeProjectName,
        string $containerName,
        bool $provisioned = false,
    ): OdooInstance {
        $instance = $this->entityManager
            ->getRepository(OdooInstance::class)
            ->findOneBy(['composeProjectName' => $composeProjectName])
            ?? new OdooInstance();

        $instance
            ->setCustomer($customer)
            ->setServer($server)
            ->setName($name)
            ->setDomain($domain)
            ->setOdooVersion($odooVersion)
            ->setStatus($status)
            ->setDatabaseName($databaseName)
            ->setAdminEmail($adminEmail)
            ->setComposeProjectName($composeProjectName)
            ->setContainerName($containerName);

        if ($provisioned && null === $instance->getLastProvisionedAt()) {
            $instance->setLastProvisionedAt(new \DateTimeImmutable('-2 days'));
        }

        $this->entityManager->persist($instance);

        return $instance;
    }

    /**
     * @param array<string, OdooInstance>    $instances
     * @param array<string, Server>          $servers
     * @param array<string, AnsiblePlaybook> $playbooks
     */
    private function seedJobs(array $instances, array $servers, array $playbooks): void
    {
        $this->upsertJob(
            $instances['acme_prod'],
            $servers['local'],
            $playbooks[AnsiblePlaybook::ACTION_PROVISION],
            AnsiblePlaybook::ACTION_PROVISION,
            AnsibleJob::STATUS_SUCCESS,
            0,
            "SIMULATED ANSIBLE RUN\nAction: provision\nInstance: Acme Production\nCompose project: acme-production\nResult: Odoo is running\n",
        );

        $this->upsertJob(
            $instances['acme_failed'],
            $servers['edge'],
            $playbooks[AnsiblePlaybook::ACTION_UPDATE],
            AnsiblePlaybook::ACTION_UPDATE,
            AnsibleJob::STATUS_FAILED,
            1,
            "SIMULATED ANSIBLE RUN\nAction: update\nInstance: Acme Failed Upgrade\nCompose project: acme-failed-upgrade\nResult: image pull failed\n",
            "ERROR: could not pull odoo:18.0 from demo registry\n",
        );
    }

    private function upsertJob(
        OdooInstance $instance,
        Server $server,
        AnsiblePlaybook $playbook,
        string $action,
        string $status,
        int $exitCode,
        string $stdout,
        ?string $stderr = null,
    ): AnsibleJob {
        $job = $this->entityManager
            ->getRepository(AnsibleJob::class)
            ->findOneBy([
                'odooInstance' => $instance,
                'action' => $action,
                'requestedBy' => self::REQUESTED_BY,
            ])
            ?? new AnsibleJob();

        $finishedAt = new \DateTimeImmutable('-1 day');

        $job
            ->setOdooInstance($instance)
            ->setServer($server)
            ->setPlaybook($playbook)
            ->setAction($action)
            ->setStatus($status)
            ->setRequestedBy(self::REQUESTED_BY)
            ->setStdoutLog($stdout)
            ->setStderrLog($stderr)
            ->setExitCode($exitCode)
            ->setStartedAt($finishedAt->modify('-2 minutes'))
            ->setFinishedAt($finishedAt);

        $this->entityManager->persist($job);

        return $job;
    }
}
