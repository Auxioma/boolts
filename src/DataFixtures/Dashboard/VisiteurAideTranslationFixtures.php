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

namespace App\DataFixtures\Dashboard;

use App\DataFixtures\FixtureEntityHelper;
use App\Entity\Translation;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Textes de la page Aide du dashboard utilisateur (même design que l'aide pro).
 * Les libellés génériques (titre FAQ, bloc service client) réutilisent les clés agency_help.*.
 */
final class VisiteurAideTranslationFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $translations = [
            'fr' => [
                'visitor_help.faq.subtitle' => 'Les réponses les plus utiles pour vos recherches, vos favoris et vos échanges avec les agences.',
                'visitor_help.support.subtitle' => 'Notre équipe répond à vos questions sur votre compte, vos recherches et vos échanges avec les agences.',
            ],
            'en' => [
                'visitor_help.faq.subtitle' => 'The most useful answers about your searches, your favorites and your conversations with agencies.',
                'visitor_help.support.subtitle' => 'Our team answers your questions about your account, your searches and your conversations with agencies.',
            ],
            'es' => [
                'visitor_help.faq.subtitle' => 'Las respuestas más útiles sobre tus búsquedas, tus favoritos y tus conversaciones con las agencias.',
                'visitor_help.support.subtitle' => 'Nuestro equipo responde a tus preguntas sobre tu cuenta, tus búsquedas y tus conversaciones con las agencias.',
            ],
            'de' => [
                'visitor_help.faq.subtitle' => 'Die hilfreichsten Antworten zu Ihren Suchen, Ihren Favoriten und Ihrem Austausch mit Agenturen.',
                'visitor_help.support.subtitle' => 'Unser Team beantwortet Ihre Fragen zu Ihrem Konto, Ihren Suchen und Ihrem Austausch mit Agenturen.',
            ],
            'pt' => [
                'visitor_help.faq.subtitle' => 'As respostas mais úteis sobre as suas pesquisas, os seus favoritos e as suas conversas com as agências.',
                'visitor_help.support.subtitle' => 'A nossa equipa responde às suas perguntas sobre a sua conta, as suas pesquisas e as suas conversas com as agências.',
            ],
            'it' => [
                'visitor_help.faq.subtitle' => 'Le risposte più utili sulle tue ricerche, i tuoi preferiti e le tue conversazioni con le agenzie.',
                'visitor_help.support.subtitle' => 'Il nostro team risponde alle tue domande sul tuo account, sulle tue ricerche e sulle conversazioni con le agenzie.',
            ],
            'nl' => [
                'visitor_help.faq.subtitle' => 'De nuttigste antwoorden over je zoekopdrachten, je favorieten en je gesprekken met makelaars.',
                'visitor_help.support.subtitle' => 'Ons team beantwoordt je vragen over je account, je zoekopdrachten en je gesprekken met makelaars.',
            ],
            'hu' => [
                'visitor_help.faq.subtitle' => 'A leghasznosabb válaszok a kereséseivel, a kedvenceivel és az ingatlanirodákkal folytatott beszélgetéseivel kapcsolatban.',
                'visitor_help.support.subtitle' => 'Csapatunk válaszol a fiókjával, a kereséseivel és az ingatlanirodákkal folytatott beszélgetéseivel kapcsolatos kérdéseire.',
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
                $translation->setPage('visitor_help');
                $manager->persist($translation);
            }
        }

        $manager->flush();
    }
}
