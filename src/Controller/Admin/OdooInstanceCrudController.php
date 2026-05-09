<?php

namespace App\Controller\Admin;

use App\Automation\AnsibleJobScheduler;
use App\Domain\OdooInstanceDomainResolver;
use App\Entity\AnsiblePlaybook;
use App\Entity\OdooInstance;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

final class OdooInstanceCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly AnsibleJobScheduler $ansibleJobScheduler,
        private readonly OdooInstanceDomainResolver $domainResolver,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return OdooInstance::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Odoo instance')
            ->setEntityLabelInPlural('Odoo instances')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $provision = Action::new('provision', 'Provision', 'fa fa-play')
            ->linkToCrudAction('provision')
            ->displayIf(static fn (OdooInstance $instance): bool => in_array($instance->getStatus(), [
                OdooInstance::STATUS_DRAFT,
                OdooInstance::STATUS_FAILED,
            ], true));

        $restart = Action::new('restart', 'Restart', 'fa fa-rotate-right')
            ->linkToCrudAction('restart')
            ->displayIf(static fn (OdooInstance $instance): bool => in_array($instance->getStatus(), [
                OdooInstance::STATUS_RUNNING,
                OdooInstance::STATUS_FAILED,
            ], true));

        $update = Action::new('updateInstance', 'Update', 'fa fa-arrow-up')
            ->linkToCrudAction('updateInstance')
            ->displayIf(static fn (OdooInstance $instance): bool => in_array($instance->getStatus(), [
                OdooInstance::STATUS_RUNNING,
                OdooInstance::STATUS_FAILED,
            ], true));

        return $actions
            ->add(Crud::PAGE_INDEX, $provision)
            ->add(Crud::PAGE_INDEX, $restart)
            ->add(Crud::PAGE_INDEX, $update)
            ->add(Crud::PAGE_DETAIL, $provision)
            ->add(Crud::PAGE_DETAIL, $restart)
            ->add(Crud::PAGE_DETAIL, $update);
    }

    #[AdminRoute(path: '/{entityId}/provision', name: 'provision', options: ['methods' => ['GET']])]
    public function provision(AdminContext $context): Response
    {
        return $this->schedule($context, AnsiblePlaybook::ACTION_PROVISION);
    }

    #[AdminRoute(path: '/{entityId}/restart', name: 'restart', options: ['methods' => ['GET']])]
    public function restart(AdminContext $context): Response
    {
        return $this->schedule($context, AnsiblePlaybook::ACTION_RESTART);
    }

    #[AdminRoute(path: '/{entityId}/update', name: 'update', options: ['methods' => ['GET']])]
    public function updateInstance(AdminContext $context): Response
    {
        return $this->schedule($context, AnsiblePlaybook::ACTION_UPDATE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('name');
        yield AssociationField::new('customer');
        yield AssociationField::new('server');
        yield ChoiceField::new('status')
            ->setChoices($this->choices(OdooInstance::STATUSES))
            ->hideOnForm();
        if (in_array($pageName, [Crud::PAGE_NEW, Crud::PAGE_EDIT], true)) {
            yield TextField::new('subdomain')
                ->setLabel('Subdomain')
                ->setHelp(sprintf('Base domain: %s', $this->domainResolver->getBaseDomain()));
        } else {
            yield TextField::new('subdomain')
                ->setLabel('Domain')
                ->formatValue(fn (mixed $value, OdooInstance $instance): string => $this->domainResolver->buildDomain($instance));
        }
        yield TextField::new('odooVersion');
        yield TextField::new('databaseName')->hideOnIndex();
        yield EmailField::new('adminEmail')->hideOnIndex();
        yield TextField::new('composeProjectName')->hideOnIndex();
        yield TextField::new('containerName')->hideOnIndex();
        yield AssociationField::new('ansibleJobs')->onlyOnDetail();
        yield DateTimeField::new('lastProvisionedAt')->hideOnForm();
        yield DateTimeField::new('lastUpdatedAt')->hideOnForm();
        yield DateTimeField::new('createdAt')->hideOnForm();
        yield DateTimeField::new('updatedAt')->hideOnForm();
    }

    public function persistEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof OdooInstance) {
            $this->normalizeSubdomain($entityInstance);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof OdooInstance) {
            $this->normalizeSubdomain($entityInstance);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    /**
     * @param list<string> $values
     *
     * @return array<string, string>
     */
    private function choices(array $values): array
    {
        return array_combine(
            array_map(static fn (string $value): string => ucfirst(str_replace('_', ' ', $value)), $values),
            $values,
        );
    }

    private function normalizeSubdomain(OdooInstance $instance): void
    {
        $instance->setSubdomain($this->domainResolver->normalizeSubdomain($instance->getSubdomain()));
    }

    private function schedule(AdminContext $context, string $action): Response
    {
        $instance = $context->getEntity()->getInstance();
        if (!$instance instanceof OdooInstance) {
            throw $this->createNotFoundException('Odoo instance not found.');
        }

        try {
            $job = $this->ansibleJobScheduler->scheduleForInstance(
                $instance,
                $action,
                $this->getRequestedBy(),
            );
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('warning', $exception->getMessage());

            return $this->redirectToRoute('admin_odoo_instance_detail', [
                'entityId' => $instance->getId(),
            ]);
        }

        $this->addFlash('success', sprintf('Queued %s job #%d.', $action, $job->getId()));

        return $this->redirectToRoute('admin_ansible_job_detail', [
            'entityId' => $job->getId(),
        ]);
    }

    private function getRequestedBy(): ?string
    {
        $user = $this->getUser();

        if ($user instanceof UserInterface) {
            return $user->getUserIdentifier();
        }

        return null;
    }
}
