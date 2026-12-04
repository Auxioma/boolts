<?php

/**
 * Copyright(c)2026 Boolts (https://boolts.com)
 *
 * Ce fichier fait partie d’un projet développé par Auxioma Web Agency pour l’entreprise Pastelit Co.
 * Tous droits réservés.
 */

namespace App\DataFixtures\Public;

use App\DataFixtures\FixtureEntityHelper;
use App\Entity\Translation;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Textes des pages des sous-menus de la navbar (templates/public/navbar_pages/).
 *
 * Contenu fourni en français (Figma « Immobilier neuf » 7389:422) ; les autres
 * langues se rabattent sur le français (framework.translator.fallbacks).
 */
final class NavbarPagesTranslationFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $translations = [
            'fr' => [
                // Immobilier neuf (Acheter)
                'navbar_pages.new_developments.label' => 'Guide du neuf',
                'navbar_pages.new_developments.intro' => 'Appartement sur plan ou maison tout juste livrée : découvrez comment comparer les programmes immobiliers neufs, comprendre la VEFA et préparer la remise des clés.',
                'navbar_pages.new_developments.hero_alt' => 'Résidence neuve avec balcons et jardins',
                'navbar_pages.new_developments.section_label' => 'Guide d’achat',
                'navbar_pages.new_developments.section1.title' => 'Comparer les programmes immobiliers neufs',
                'navbar_pages.new_developments.section1.text1' => 'Commencez par le quartier : transports, commerces, écoles et projets à proximité. Visitez si possible le site à plusieurs moments de la journée pour mieux juger l’exposition et le bruit.',
                'navbar_pages.new_developments.section1.text2' => 'Comparez ensuite les lots : orientation, agencement, rangements, extérieur et stationnement. Vérifiez dans la notice descriptive ce qui est vraiment inclus dans le prix, plutôt que de vous fier aux visuels de présentation.',
                'navbar_pages.new_developments.figure_alt' => 'Intérieur d’un appartement neuf avec terrasse',
                'navbar_pages.new_developments.figure_caption' => 'Pour lire un plan, projetez vos meubles et vérifiez les espaces de circulation.',
                'navbar_pages.new_developments.section2.title' => 'Comprendre l’achat sur plan (VEFA)',
                'navbar_pages.new_developments.section2.text1' => 'La vente en l’état futur d’achèvement (VEFA) permet d’acheter un logement avant la fin de sa construction. Vous pouvez signer un contrat de réservation, puis l’acte authentique chez le notaire. En principe, le paiement se fait par étapes, selon l’avancement des travaux.',
                'navbar_pages.new_developments.section2.text2' => 'Relisez le plan, la notice descriptive et les conditions de livraison. Budgétez aussi les frais d’acquisition, les options, le déménagement et, si nécessaire, le chevauchement avec votre loyer actuel.',
                'navbar_pages.new_developments.section3.title' => 'Préparer la livraison du logement',
                'navbar_pages.new_developments.section3.text1' => 'À la remise des clés, apportez le plan et la notice. Testez les ouvrants, les prises, les équipements et les points d’eau. Notez les défauts et les écarts dans le procès-verbal de livraison, avec des photos si possible.',
                'navbar_pages.new_developments.section3.text2' => 'Repérez les garanties applicables, leur point de départ et la marche à suivre pour signaler un problème. Conservez vos documents et les échanges avec le promoteur pour suivre la levée des réserves.',
                'navbar_pages.new_developments.summary_title' => 'Dans ce guide',
                'navbar_pages.new_developments.tip_label' => 'Le conseil Boolts',
                'navbar_pages.new_developments.tip_text' => 'Avant de réserver, vérifiez le plan, la notice descriptive et le délai de livraison.',
                'navbar_pages.new_developments.faq_label' => 'Questions fréquentes',
                'navbar_pages.new_developments.faq_title' => 'Vos questions sur l’immobilier neuf',
                'navbar_pages.new_developments.faq1.question' => 'Peut-on visiter le logement avant d’acheter ?',
                'navbar_pages.new_developments.faq1.answer' => 'Si le logement est terminé, une visite est généralement possible. Pour un achat sur plan, vous pouvez visiter le quartier et, selon le programme, un logement témoin. Le plan et la notice restent vos références pour le lot choisi.',
                'navbar_pages.new_developments.faq2.question' => 'Les frais d’acquisition sont-ils réduits dans le neuf ?',
                'navbar_pages.new_developments.faq2.answer' => 'Ils sont généralement plus faibles que dans l’ancien lors d’une vente neuve soumise à la TVA. Demandez une estimation au notaire pour le bien qui vous intéresse.',
                'navbar_pages.new_developments.faq3.question' => 'Que faire si je constate un défaut à la livraison ?',
                'navbar_pages.new_developments.faq3.answer' => 'Inscrivez le défaut au procès-verbal de livraison et gardez une preuve écrite. Si vous le découvrez après la remise des clés, signalez-le sans attendre au promoteur et vérifiez les délais qui s’appliquent à votre situation.',
                'navbar_pages.new_developments.related_title' => 'À lire aussi',
                'navbar_pages.new_developments.related_label' => 'Guide Boolts',
                'navbar_pages.new_developments.related_text' => 'Maison, appartement, terrain ou local : découvrez comment comparer les annonces et organiser vos visites.',
            ],
        ];

        foreach ($translations as $locale => $items) {
            foreach ($items as $key => $value) {
                $translation = FixtureEntityHelper::findOrCreate($manager, Translation::class, [
                    'translationKey' => $key,
                    'locale' => $locale,
                ]);
                $translation->setTranslationKey($key);
                $translation->setLocale($locale);
                $translation->setTranslation($value);
                $translation->setPage('navbar_pages');

                $manager->persist($translation);
            }
        }

        $manager->flush();
    }
}
