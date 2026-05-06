<?php

namespace App\Controller\Admin;

use App\Automation\AnsibleJobScheduler;
use App\Entity\AnsibleJob;
use App\Entity\AnsiblePlaybook;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CodeEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

final class AnsibleJobCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly AnsibleJobScheduler $ansibleJobScheduler,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return AnsibleJob::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Ansible job')
            ->setEntityLabelInPlural('Ansible jobs')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $retry = Action::new('retry', 'Retry', 'fa fa-rotate-right')
            ->linkToCrudAction('retry')
            ->displayIf(static fn (AnsibleJob $job): bool => AnsibleJob::STATUS_FAILED === $job->getStatus());

        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $retry)
            ->add(Crud::PAGE_DETAIL, $retry);
    }

    #[AdminRoute(path: '/{entityId}/retry', name: 'retry', options: ['methods' => ['GET']])]
    public function retry(AdminContext $context): Response
    {
        $failedJob = $context->getEntity()->getInstance();
        if (!$failedJob instanceof AnsibleJob) {
            throw $this->createNotFoundException('Ansible job not found.');
        }

        try {
            $job = $this->ansibleJobScheduler->retry($failedJob, $this->getRequestedBy());
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('warning', $exception->getMessage());

            return $this->redirectToRoute('admin_ansible_job_detail', [
                'entityId' => $failedJob->getId(),
            ]);
        }

        $this->addFlash('success', sprintf('Queued retry job #%d.', $job->getId()));

        return $this->redirectToRoute('admin_ansible_job_detail', [
            'entityId' => $job->getId(),
        ]);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('odooInstance');
        yield AssociationField::new('server');
        yield AssociationField::new('playbook');
        yield ChoiceField::new('action')
            ->setChoices($this->choices(AnsiblePlaybook::ACTIONS))
            ->setDisabled();
        yield ChoiceField::new('status')
            ->setChoices($this->choices(AnsibleJob::STATUSES))
            ->setDisabled();
        yield EmailField::new('requestedBy')->hideOnIndex();
        yield IntegerField::new('exitCode')->hideOnIndex();
        yield DateTimeField::new('startedAt')->hideOnIndex();
        yield DateTimeField::new('finishedAt')->hideOnIndex();
        yield AssociationField::new('retryOf')->hideOnIndex();
        yield CodeEditorField::new('stdoutLog')
            ->setLanguage('shell')
            ->setNumOfRows(18)
            ->hideOnIndex()
            ->setDisabled();
        yield CodeEditorField::new('stderrLog')
            ->setLanguage('shell')
            ->setNumOfRows(12)
            ->hideOnIndex()
            ->setDisabled();
        yield DateTimeField::new('createdAt')->hideOnForm();
        yield DateTimeField::new('updatedAt')->hideOnForm();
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

    private function getRequestedBy(): ?string
    {
        $user = $this->getUser();

        if ($user instanceof UserInterface) {
            return $user->getUserIdentifier();
        }

        return null;
    }
}
