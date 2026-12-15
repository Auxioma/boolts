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

final class AgenceImmobiliereAideTranslationFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $translations = [
            'fr' => [
                'agency_help.faq.title' => 'FAQ',
                'agency_help.faq.subtitle' => 'Les réponses les plus utiles pour gérer vos annonces, vos paiements et vos échanges avec les utilisateurs.',
                'agency_help.support.title' => 'Besoin d’un coup de main ?',
                'agency_help.support.subtitle' => 'Notre équipe répond à vos questions sur les annonces, les paiements et les échanges avec les utilisateurs.',
                'agency_help.support.personal_help' => 'Une aide personnalisée',
                'agency_help.support.chat_team' => 'Échangez avec notre équipe',
                'agency_help.support.contact' => 'Contacter le service client',
                'agency_help.support.password_warning' => 'Ne partagez jamais votre mot de passe.',
            ],
            'en' => [
                'agency_help.faq.title' => 'FAQ',
                'agency_help.faq.subtitle' => 'The most useful answers for managing your listings, payments and conversations with users.',
                'agency_help.support.title' => 'Need a hand?',
                'agency_help.support.subtitle' => 'Our team answers your questions about listings, payments and conversations with users.',
                'agency_help.support.personal_help' => 'Personal assistance',
                'agency_help.support.chat_team' => 'Chat with our team',
                'agency_help.support.contact' => 'Contact customer service',
                'agency_help.support.password_warning' => 'Never share your password.',
            ],
            'es' => [
                'agency_help.faq.title' => 'Preguntas frecuentes',
                'agency_help.faq.subtitle' => 'Las respuestas más útiles para gestionar tus anuncios, tus pagos y tus conversaciones con los usuarios.',
                'agency_help.support.title' => '¿Necesitas ayuda?',
                'agency_help.support.subtitle' => 'Nuestro equipo responde a tus preguntas sobre anuncios, pagos y conversaciones con los usuarios.',
                'agency_help.support.personal_help' => 'Ayuda personalizada',
                'agency_help.support.chat_team' => 'Habla con nuestro equipo',
                'agency_help.support.contact' => 'Contactar con atención al cliente',
                'agency_help.support.password_warning' => 'Nunca compartas tu contraseña.',
            ],
            'de' => [
                'agency_help.faq.title' => 'FAQ',
                'agency_help.faq.subtitle' => 'Die hilfreichsten Antworten zur Verwaltung Ihrer Anzeigen, Zahlungen und Nachrichten mit Nutzern.',
                'agency_help.support.title' => 'Brauchen Sie Hilfe?',
                'agency_help.support.subtitle' => 'Unser Team beantwortet Ihre Fragen zu Anzeigen, Zahlungen und Nachrichten mit Nutzern.',
                'agency_help.support.personal_help' => 'Persönliche Unterstützung',
                'agency_help.support.chat_team' => 'Schreiben Sie unserem Team',
                'agency_help.support.contact' => 'Kundenservice kontaktieren',
                'agency_help.support.password_warning' => 'Geben Sie niemals Ihr Passwort weiter.',
            ],
            'pt' => [
                'agency_help.faq.title' => 'Perguntas frequentes',
                'agency_help.faq.subtitle' => 'As respostas mais úteis para gerir os seus anúncios, pagamentos e conversas com os utilizadores.',
                'agency_help.support.title' => 'Precisa de ajuda?',
                'agency_help.support.subtitle' => 'A nossa equipa responde às suas perguntas sobre anúncios, pagamentos e conversas com os utilizadores.',
                'agency_help.support.personal_help' => 'Ajuda personalizada',
                'agency_help.support.chat_team' => 'Fale com a nossa equipa',
                'agency_help.support.contact' => 'Contactar o apoio ao cliente',
                'agency_help.support.password_warning' => 'Nunca partilhe a sua palavra-passe.',
            ],
            'it' => [
                'agency_help.faq.title' => 'FAQ',
                'agency_help.faq.subtitle' => 'Le risposte più utili per gestire i tuoi annunci, i pagamenti e le conversazioni con gli utenti.',
                'agency_help.support.title' => 'Hai bisogno di aiuto?',
                'agency_help.support.subtitle' => 'Il nostro team risponde alle tue domande su annunci, pagamenti e conversazioni con gli utenti.',
                'agency_help.support.personal_help' => 'Un aiuto personalizzato',
                'agency_help.support.chat_team' => 'Parla con il nostro team',
                'agency_help.support.contact' => 'Contatta il servizio clienti',
                'agency_help.support.password_warning' => 'Non condividere mai la tua password.',
            ],
            'nl' => [
                'agency_help.faq.title' => 'Veelgestelde vragen',
                'agency_help.faq.subtitle' => 'De handigste antwoorden om je advertenties, betalingen en gesprekken met gebruikers te beheren.',
                'agency_help.support.title' => 'Hulp nodig?',
                'agency_help.support.subtitle' => 'Ons team beantwoordt je vragen over advertenties, betalingen en gesprekken met gebruikers.',
                'agency_help.support.personal_help' => 'Persoonlijke hulp',
                'agency_help.support.chat_team' => 'Chat met ons team',
                'agency_help.support.contact' => 'Contact opnemen met de klantenservice',
                'agency_help.support.password_warning' => 'Deel nooit je wachtwoord.',
            ],
            'hu' => [
                'agency_help.faq.title' => 'GYIK',
                'agency_help.faq.subtitle' => 'A leghasznosabb válaszok a hirdetései, a fizetései és a felhasználókkal folytatott beszélgetései kezeléséhez.',
                'agency_help.support.title' => 'Segítségre van szüksége?',
                'agency_help.support.subtitle' => 'Csapatunk válaszol a hirdetésekkel, fizetésekkel és a felhasználókkal folytatott beszélgetésekkel kapcsolatos kérdéseire.',
                'agency_help.support.personal_help' => 'Személyre szabott segítség',
                'agency_help.support.chat_team' => 'Beszéljen csapatunkkal',
                'agency_help.support.contact' => 'Kapcsolatfelvétel az ügyfélszolgálattal',
                'agency_help.support.password_warning' => 'Soha ne ossza meg a jelszavát.',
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
                $translation->setPage('agency_help');
                $manager->persist($translation);
            }
        }

        $manager->flush();
    }
}
