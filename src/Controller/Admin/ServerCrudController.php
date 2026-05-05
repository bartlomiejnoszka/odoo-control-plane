<?php

namespace App\Controller\Admin;

use App\Entity\Server;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class ServerCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Server::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Server')
            ->setEntityLabelInPlural('Servers')
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('name');
        yield ChoiceField::new('status')
            ->setChoices($this->choices(Server::STATUSES));
        yield TextField::new('hostname');
        yield TextField::new('sshHost');
        yield IntegerField::new('sshPort');
        yield TextField::new('sshUser');
        yield TextField::new('sshKeyPath')->hideOnIndex();
        yield TextField::new('region')->setRequired(false);
        yield TextField::new('role')->setRequired(false);
        yield IntegerField::new('cpuCores')->setRequired(false);
        yield IntegerField::new('memoryMb')->setRequired(false);
        yield AssociationField::new('odooInstances')->onlyOnDetail();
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
