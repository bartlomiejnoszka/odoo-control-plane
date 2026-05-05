<?php

namespace App\Controller\Admin;

use App\Entity\OdooInstance;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class OdooInstanceCrudController extends AbstractCrudController
{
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

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('name');
        yield AssociationField::new('customer');
        yield AssociationField::new('server');
        yield ChoiceField::new('status')
            ->setChoices($this->choices(OdooInstance::STATUSES))
            ->hideOnForm();
        yield TextField::new('domain');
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
