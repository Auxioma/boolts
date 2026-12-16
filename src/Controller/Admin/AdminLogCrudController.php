<?php

/**
 * Copyright(c)2026 Boolts (https://boolts.com)
 *
 * Ce fichier fait partie d’un projet développé par Auxioma Web Agency pour l’entreprise Pastelit Co.
 * Tous droits réservés.
 *
 * Ce code source est la propriété exclusive de Auxioma Web Agency et Pastelit Co.
 * Toute reproduction, modification, distribution ou utilisation sans autorisation préalable est interdite.
 */

namespace App\Controller\Admin;

use App\Entity\AdminLog;
use App\Entity\Enum\AdminLogAction;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;

/**
 * Journal des actions du back-office, en lecture seule.
 *
 * @extends AbstractCrudController<AdminLog>
 */
class AdminLogCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AdminLog::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('entrée du journal')
            ->setEntityLabelInPlural('Journal des actions')
            ->setPageTitle(Crud::PAGE_INDEX, 'Journal des actions des administrateurs')
            ->setPageTitle(Crud::PAGE_DETAIL, 'Détail de l’action')
            ->setHelp(Crud::PAGE_INDEX, 'Ce journal est en lecture seule : aucune entrée ne peut être modifiée ni supprimée.')
            ->setSearchFields(['adminEmail', 'ipAddress', 'description', 'entityType', 'entityId', 'url', 'requestId'])
            ->setDefaultSort(['id' => 'DESC'])
            ->setPaginatorPageSize(50);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(DateTimeFilter::new('createdAt', 'Date'))
            ->add(TextFilter::new('adminEmail', 'Administrateur'))
            ->add(ChoiceFilter::new('action', 'Type d’action')->setChoices(self::actionChoices())->canSelectMultiple())
            ->add(TextFilter::new('ipAddress', 'Adresse IP'))
            ->add(TextFilter::new('entityType', 'Type d’élément'))
            ->add(TextFilter::new('entityId', 'ID de l’élément'))
            ->add(TextFilter::new('requestId', 'Identifiant de requête'));
    }

    public function configureFields(string $pageName): iterable
    {
        $badges = [];

        foreach (AdminLogAction::cases() as $action) {
            $badges[$action->value] = $action->badge();
        }

        yield IdField::new('id', 'N°');
        yield DateTimeField::new('createdAt', 'Date')->setFormat('dd/MM/yyyy HH:mm:ss');
        yield TextField::new('adminEmail', 'Administrateur');
        yield IntegerField::new('adminId', 'ID administrateur')->onlyOnDetail();
        yield ChoiceField::new('action', 'Type d’action')->setChoices(self::actionChoices())->renderAsBadges($badges);
        yield TextField::new('description', 'Description')->setMaxLength(Crud::PAGE_DETAIL === $pageName ? 500 : 120);
        yield TextField::new('ipAddress', 'Adresse IP');
        yield IntegerField::new('statusCode', 'Code HTTP')->onlyOnDetail();
        yield TextField::new('entityType', 'Type d’élément')->onlyOnDetail();
        yield TextField::new('entityId', 'ID de l’élément')->onlyOnDetail();
        yield TextField::new('httpMethod', 'Méthode HTTP')->onlyOnDetail();
        yield TextField::new('url', 'Adresse demandée')->setMaxLength(8000)->onlyOnDetail();
        yield TextField::new('userAgent', 'Navigateur')->setMaxLength(512)->onlyOnDetail();
        yield TextField::new('requestId', 'Identifiant de requête')->onlyOnDetail();
        yield Field::new('changes', 'Valeurs avant / après')
            ->setTemplatePath('admin/field/admin_log_changes.html.twig')
            ->onlyOnDetail();
    }

    /**
     * @return array<string, string>
     */
    private static function actionChoices(): array
    {
        $choices = [];

        foreach (AdminLogAction::cases() as $action) {
            $choices[$action->label()] = $action->value;
        }

        return $choices;
    }
}
