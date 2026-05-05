<?php

namespace App\Controller\Admin;

use App\Entity\AnsibleJob;
use App\Entity\AnsiblePlaybook;
use App\Entity\Customer;
use App\Entity\OdooInstance;
use App\Entity\Server;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'customers' => $this->entityManager->getRepository(Customer::class)->count([]),
                'servers' => $this->entityManager->getRepository(Server::class)->count([]),
                'instances' => $this->entityManager->getRepository(OdooInstance::class)->count([]),
                'playbooks' => $this->entityManager->getRepository(AnsiblePlaybook::class)->count([]),
                'jobs' => $this->entityManager->getRepository(AnsibleJob::class)->count([]),
            ],
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Odoo Control Plane');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-gauge');

        yield MenuItem::section('Control plane');
        yield MenuItem::linkTo(CustomerCrudController::class, 'Customers', 'fa fa-building');
        yield MenuItem::linkTo(ServerCrudController::class, 'Servers', 'fa fa-server');
        yield MenuItem::linkTo(OdooInstanceCrudController::class, 'Odoo instances', 'fa fa-cubes');

        yield MenuItem::section('Automation');
        yield MenuItem::linkTo(AnsiblePlaybookCrudController::class, 'Playbooks', 'fa fa-book');
        yield MenuItem::linkTo(AnsibleJobCrudController::class, 'Jobs', 'fa fa-list-check');
    }
}
