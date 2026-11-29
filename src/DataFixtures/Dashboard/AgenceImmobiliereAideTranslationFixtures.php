<?php

/**
 * Copyright(c)2026 Boolts (https://boolts.com)
 *
 * Ce fichier fait partie d’un projet développé par Auxioma Web Agency pour l’entreprise Pastelit Co.
 * Tous droits réservés.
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
                'agency_help.faq.q1.question' => 'Comment publier une nouvelle annonce ?',
                'agency_help.faq.q1.answer' => 'Cliquez sur « Déposer une annonce » dans le menu principal, choisissez le type de bien, ajoutez vos photos et validez les informations essentielles.',
                'agency_help.faq.q2.question' => 'Où retrouver mes messages avec les acheteurs ?',
                'agency_help.faq.q2.answer' => 'Vos échanges sont disponibles dans la rubrique « Messagerie » du menu latéral. Vous recevez aussi une notification à chaque nouveau message.',
                'agency_help.faq.q3.question' => 'Comment modifier mon abonnement ou mes factures ?',
                'agency_help.faq.q3.answer' => 'Allez dans « Mon compte » puis « Options & abonnements » ou « Mes factures » pour gérer vos offres, vos prélèvements et vos justificatifs.',
                'agency_help.faq.q4.question' => 'Comment demander une aide personnalisée ?',
                'agency_help.faq.q4.answer' => 'Utilisez le bouton de chat ci-contre. Décrivez votre besoin et précisez l’annonce concernée pour faciliter la prise en charge.',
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
                'agency_help.faq.q1.question' => 'How do I publish a new listing?',
                'agency_help.faq.q1.answer' => 'Click “Post a listing” in the main menu, choose the property type, add your photos and confirm the key information.',
                'agency_help.faq.q2.question' => 'Where can I find my messages with buyers?',
                'agency_help.faq.q2.answer' => 'Your conversations are available in the “Inbox” section of the side menu. You also receive a notification for each new message.',
                'agency_help.faq.q3.question' => 'How do I change my subscription or invoices?',
                'agency_help.faq.q3.answer' => 'Go to “My account”, then “Options & subscriptions” or “My invoices” to manage your plans, direct debits and receipts.',
                'agency_help.faq.q4.question' => 'How do I request personal assistance?',
                'agency_help.faq.q4.answer' => 'Use the chat button opposite. Describe your need and specify the listing concerned so we can help you faster.',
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
                'agency_help.faq.q1.question' => '¿Cómo publico un nuevo anuncio?',
                'agency_help.faq.q1.answer' => 'Haz clic en «Publicar un anuncio» en el menú principal, elige el tipo de inmueble, añade tus fotos y valida la información esencial.',
                'agency_help.faq.q2.question' => '¿Dónde encuentro mis mensajes con los compradores?',
                'agency_help.faq.q2.answer' => 'Tus conversaciones están disponibles en la sección «Mensajería» del menú lateral. También recibes una notificación con cada mensaje nuevo.',
                'agency_help.faq.q3.question' => '¿Cómo modifico mi suscripción o mis facturas?',
                'agency_help.faq.q3.answer' => 'Ve a «Mi cuenta» y luego a «Opciones y suscripciones» o «Mis facturas» para gestionar tus ofertas, domiciliaciones y justificantes.',
                'agency_help.faq.q4.question' => '¿Cómo solicito ayuda personalizada?',
                'agency_help.faq.q4.answer' => 'Utiliza el botón de chat de al lado. Describe tu necesidad e indica el anuncio afectado para facilitar la atención.',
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
                'agency_help.faq.q1.question' => 'Wie veröffentliche ich eine neue Anzeige?',
                'agency_help.faq.q1.answer' => 'Klicken Sie im Hauptmenü auf „Anzeige aufgeben“, wählen Sie die Immobilienart, fügen Sie Ihre Fotos hinzu und bestätigen Sie die wichtigsten Angaben.',
                'agency_help.faq.q2.question' => 'Wo finde ich meine Nachrichten mit Käufern?',
                'agency_help.faq.q2.answer' => 'Ihre Unterhaltungen finden Sie im Bereich „Nachrichten“ des Seitenmenüs. Bei jeder neuen Nachricht erhalten Sie außerdem eine Benachrichtigung.',
                'agency_help.faq.q3.question' => 'Wie ändere ich mein Abonnement oder meine Rechnungen?',
                'agency_help.faq.q3.answer' => 'Gehen Sie zu „Mein Konto“ und dann zu „Optionen & Abonnements“ oder „Meine Rechnungen“, um Ihre Angebote, Lastschriften und Belege zu verwalten.',
                'agency_help.faq.q4.question' => 'Wie fordere ich persönliche Unterstützung an?',
                'agency_help.faq.q4.answer' => 'Nutzen Sie den Chat-Button nebenan. Beschreiben Sie Ihr Anliegen und nennen Sie die betreffende Anzeige, damit wir Ihnen schneller helfen können.',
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
                'agency_help.faq.q1.question' => 'Como publico um novo anúncio?',
                'agency_help.faq.q1.answer' => 'Clique em «Publicar um anúncio» no menu principal, escolha o tipo de imóvel, adicione as suas fotos e valide as informações essenciais.',
                'agency_help.faq.q2.question' => 'Onde encontro as minhas mensagens com os compradores?',
                'agency_help.faq.q2.answer' => 'As suas conversas estão disponíveis na secção «Mensagens» do menu lateral. Também recebe uma notificação a cada nova mensagem.',
                'agency_help.faq.q3.question' => 'Como altero a minha subscrição ou as minhas faturas?',
                'agency_help.faq.q3.answer' => 'Aceda a «A minha conta» e depois a «Opções e subscrições» ou «As minhas faturas» para gerir as suas ofertas, débitos diretos e comprovativos.',
                'agency_help.faq.q4.question' => 'Como peço ajuda personalizada?',
                'agency_help.faq.q4.answer' => 'Utilize o botão de chat ao lado. Descreva a sua necessidade e indique o anúncio em causa para facilitar o atendimento.',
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
                'agency_help.faq.q1.question' => 'Come pubblico un nuovo annuncio?',
                'agency_help.faq.q1.answer' => 'Clicca su «Pubblica un annuncio» nel menu principale, scegli il tipo di immobile, aggiungi le foto e conferma le informazioni essenziali.',
                'agency_help.faq.q2.question' => 'Dove trovo i miei messaggi con gli acquirenti?',
                'agency_help.faq.q2.answer' => 'Le tue conversazioni sono disponibili nella sezione «Messaggi» del menu laterale. Ricevi anche una notifica per ogni nuovo messaggio.',
                'agency_help.faq.q3.question' => 'Come modifico il mio abbonamento o le mie fatture?',
                'agency_help.faq.q3.answer' => 'Vai su «Il mio account» e poi su «Opzioni e abbonamenti» o «Le mie fatture» per gestire offerte, addebiti e giustificativi.',
                'agency_help.faq.q4.question' => 'Come richiedo un aiuto personalizzato?',
                'agency_help.faq.q4.answer' => 'Usa il pulsante della chat qui accanto. Descrivi la tua esigenza e indica l’annuncio interessato per facilitare l’assistenza.',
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
                'agency_help.faq.q1.question' => 'Hoe plaats ik een nieuwe advertentie?',
                'agency_help.faq.q1.answer' => 'Klik in het hoofdmenu op „Advertentie plaatsen”, kies het type woning, voeg je foto’s toe en bevestig de belangrijkste gegevens.',
                'agency_help.faq.q2.question' => 'Waar vind ik mijn berichten met kopers?',
                'agency_help.faq.q2.answer' => 'Je gesprekken staan in de rubriek „Berichten” van het zijmenu. Je ontvangt ook een melding bij elk nieuw bericht.',
                'agency_help.faq.q3.question' => 'Hoe wijzig ik mijn abonnement of mijn facturen?',
                'agency_help.faq.q3.answer' => 'Ga naar „Mijn account” en daarna naar „Opties & abonnementen” of „Mijn facturen” om je aanbiedingen, incasso’s en bewijsstukken te beheren.',
                'agency_help.faq.q4.question' => 'Hoe vraag ik persoonlijke hulp aan?',
                'agency_help.faq.q4.answer' => 'Gebruik de chatknop hiernaast. Beschrijf je vraag en vermeld de betreffende advertentie zodat we je sneller kunnen helpen.',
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
                'agency_help.faq.q1.question' => 'Hogyan tehetek közzé új hirdetést?',
                'agency_help.faq.q1.answer' => 'Kattintson a főmenüben a „Hirdetés feladása” gombra, válassza ki az ingatlan típusát, adja hozzá a fotóit, és erősítse meg a legfontosabb adatokat.',
                'agency_help.faq.q2.question' => 'Hol találom a vevőkkel folytatott üzeneteimet?',
                'agency_help.faq.q2.answer' => 'Beszélgetései az oldalsó menü „Üzenetek” rovatában érhetők el. Minden új üzenetről értesítést is kap.',
                'agency_help.faq.q3.question' => 'Hogyan módosíthatom az előfizetésemet vagy a számláimat?',
                'agency_help.faq.q3.answer' => 'Lépjen a „Fiókom”, majd az „Opciók és előfizetések” vagy a „Számláim” menüpontra az ajánlatai, a beszedések és az igazolások kezeléséhez.',
                'agency_help.faq.q4.question' => 'Hogyan kérhetek személyre szabott segítséget?',
                'agency_help.faq.q4.answer' => 'Használja a mellette található csevegés gombot. Írja le, mire van szüksége, és adja meg az érintett hirdetést a gyorsabb ügyintézés érdekében.',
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
