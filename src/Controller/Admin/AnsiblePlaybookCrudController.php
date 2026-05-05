<?php

namespace App\Controller\Admin;

use App\Entity\AnsiblePlaybook;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class AnsiblePlaybookCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AnsiblePlaybook::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Ansible playbook')
            ->setEntityLabelInPlural('Ansible playbooks')
            ->setDefaultSort(['action' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('name');
        yield ChoiceField::new('action')
            ->setChoices($this->choices(AnsiblePlaybook::ACTIONS));
        yield TextField::new('path');
        yield BooleanField::new('enabled');
        yield TextareaField::new('description')
            ->setRequired(false)
            ->setNumOfRows(4)
            ->hideOnIndex();
        yield AssociationField::new('ansibleJobs')->onlyOnDetail();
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
