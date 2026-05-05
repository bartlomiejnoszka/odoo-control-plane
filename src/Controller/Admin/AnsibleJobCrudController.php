<?php

namespace App\Controller\Admin;

use App\Entity\AnsibleJob;
use App\Entity\AnsiblePlaybook;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CodeEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;

final class AnsibleJobCrudController extends AbstractCrudController
{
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
        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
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
}
