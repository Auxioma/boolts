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

use App\Entity\Faq;
use App\Entity\FaqTranslation;
use App\Form\Admin\FaqTranslationType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Intl\Languages;

/**
 * FAQ des pages Aide (utilisateurs / agences). Chaque question a un bloc par langue du site.
 *
 * @extends AbstractCrudController<Faq>
 */
final class FaqCrudController extends AbstractCrudController
{
    private const array AUDIENCES = [
        'Utilisateurs' => Faq::AUDIENCE_USER,
        'Agences' => Faq::AUDIENCE_AGENCY,
    ];

    public function __construct(
        /** @var list<string> Langues du site (cf. app.languages). */
        #[Autowire('%app.languages%')]
        private readonly array $languages,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Faq::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('question')
            ->setEntityLabelInPlural('questions')
            ->setPageTitle(Crud::PAGE_INDEX, 'FAQ')
            ->setPageTitle(Crud::PAGE_NEW, 'Ajouter une question')
            ->setPageTitle(Crud::PAGE_EDIT, 'Modifier la question')
            ->setPageTitle(Crud::PAGE_DETAIL, 'Détail de la question')
            ->setDefaultSort(['audience' => 'ASC', 'position' => 'ASC']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(ChoiceFilter::new('audience', 'Public')->setChoices(self::AUDIENCES));
    }

    /**
     * Nouvelle question : un bloc vide par langue du site.
     */
    public function createEntity(string $entityFqcn): Faq
    {
        $faq = new Faq();
        $this->addMissingTranslations($faq);

        return $faq;
    }

    /**
     * Question existante : ajoute les langues manquantes (ex. langue ajoutée au site après coup).
     */
    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        $faq = $entityDto->getInstance();

        if ($faq instanceof Faq) {
            $this->addMissingTranslations($faq);
        }

        return parent::createEditFormBuilder($entityDto, $formOptions, $context);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'ID')->hideOnForm();
        yield ChoiceField::new('audience', 'Public')
            ->setChoices(self::AUDIENCES)
            ->renderAsBadges([Faq::AUDIENCE_USER => 'info', Faq::AUDIENCE_AGENCY => 'success'])
            ->setColumns(6);
        yield IntegerField::new('position', 'Position')
            ->setHelp('Ordre d’affichage dans la FAQ (1 = en premier).')
            ->setColumns(6);
        yield TextField::new('question', 'Question')->hideOnForm();
        yield CollectionField::new('translations', 'Traductions')
            ->onlyOnForms()
            ->setEntryType(FaqTranslationType::class)
            // Titre de chaque bloc : nom de la langue, ex. « Allemand (de) ».
            ->setEntryToStringMethod(static fn (?FaqTranslation $translation): string => null !== $translation?->getLocale()
                ? mb_convert_case(Languages::getName($translation->getLocale(), 'fr'), \MB_CASE_TITLE).' ('.$translation->getLocale().')'
                : '')
            ->allowAdd(false)
            ->allowDelete(false)
            ->renderExpanded()
            ->setColumns(12);
    }

    private function addMissingTranslations(Faq $faq): void
    {
        // addTranslation() plutôt que translate() + mergeNewTranslations(), qui ignore les traductions vides.
        foreach ($this->languages as $locale) {
            if (!$faq->getTranslations()->containsKey($locale)) {
                $translation = new FaqTranslation();
                $translation->setLocale($locale);
                $faq->addTranslation($translation);
            }
        }
    }
}
