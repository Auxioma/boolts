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

use App\Entity\Faq;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * FAQ des pages Aide (utilisateurs / agences), question et réponse dans les 8 langues du site.
 * Rejouable : une question est retrouvée par son public et sa position.
 */
final class FaqFixtures extends Fixture
{
    /**
     * Public => liste ordonnée de questions, chacune : locale => [question, réponse].
     *
     * @var array<string, list<array<string, array{0: string, 1: string}>>>
     */
    private const array FAQS = [
        Faq::AUDIENCE_USER => [
            [
                'fr' => ['Comment enregistrer un bien en favori ?', 'Cliquez sur l’icône en forme de cœur d’une annonce. Vous retrouvez ensuite tous vos biens enregistrés dans la rubrique « Mes favoris ».'],
                'en' => ['How do I save a property to my favorites?', 'Click the heart icon on a listing. You will then find all your saved properties in the “My favorites” section.'],
                'es' => ['¿Cómo guardo un inmueble en favoritos?', 'Haz clic en el icono del corazón de un anuncio. Encontrarás todos tus inmuebles guardados en la sección «Mis favoritos».'],
                'de' => ['Wie speichere ich eine Immobilie als Favorit?', 'Klicken Sie auf das Herzsymbol einer Anzeige. Alle gespeicherten Immobilien finden Sie anschließend im Bereich „Meine Favoriten“.'],
                'pt' => ['Como guardo um imóvel nos favoritos?', 'Clique no ícone de coração de um anúncio. Encontrará depois todos os imóveis guardados na secção «Os meus favoritos».'],
                'it' => ['Come salvo un immobile nei preferiti?', 'Fai clic sull’icona a forma di cuore di un annuncio. Troverai poi tutti gli immobili salvati nella sezione «I miei preferiti».'],
                'nl' => ['Hoe sla ik een woning op als favoriet?', 'Klik op het hartje bij een advertentie. Al je opgeslagen woningen vind je daarna in het onderdeel ‘Mijn favorieten’.'],
                'hu' => ['Hogyan menthetek el egy ingatlant a kedvencek közé?', 'Kattintson a hirdetés szív ikonjára. Az elmentett ingatlanokat ezután a „Kedvenceim” rovatban találja.'],
            ],
            [
                'fr' => ['Comment contacter une agence ?', 'Depuis la page d’un bien, utilisez le bouton de contact pour envoyer un message. Vos conversations sont ensuite disponibles dans la rubrique « Messagerie ».'],
                'en' => ['How do I contact an agency?', 'From a property page, use the contact button to send a message. Your conversations are then available in the “Messages” section.'],
                'es' => ['¿Cómo contacto con una agencia?', 'Desde la página de un inmueble, utiliza el botón de contacto para enviar un mensaje. Tus conversaciones estarán disponibles en la sección «Mensajes».'],
                'de' => ['Wie kontaktiere ich eine Agentur?', 'Nutzen Sie auf der Seite einer Immobilie die Kontaktschaltfläche, um eine Nachricht zu senden. Ihre Unterhaltungen finden Sie danach im Bereich „Nachrichten“.'],
                'pt' => ['Como contacto uma agência?', 'Na página de um imóvel, utilize o botão de contacto para enviar uma mensagem. As suas conversas ficam depois disponíveis na secção «Mensagens».'],
                'it' => ['Come contatto un’agenzia?', 'Dalla pagina di un immobile, usa il pulsante di contatto per inviare un messaggio. Le tue conversazioni saranno poi disponibili nella sezione «Messaggi».'],
                'nl' => ['Hoe neem ik contact op met een makelaar?', 'Gebruik op de pagina van een woning de contactknop om een bericht te sturen. Je gesprekken vind je daarna in het onderdeel ‘Berichten’.'],
                'hu' => ['Hogyan vehetem fel a kapcsolatot egy ingatlanirodával?', 'Az ingatlan oldalán a kapcsolatfelvétel gombbal küldhet üzenetet. Beszélgetéseit ezután az „Üzenetek” rovatban éri el.'],
            ],
            [
                'fr' => ['Comment modifier les informations de mon compte ?', 'Rendez-vous dans la rubrique « Paramètres » du menu pour mettre à jour vos informations personnelles et votre mot de passe.'],
                'en' => ['How do I change my account details?', 'Go to the “Settings” section of the menu to update your personal details and your password.'],
                'es' => ['¿Cómo modifico los datos de mi cuenta?', 'Ve a la sección «Ajustes» del menú para actualizar tus datos personales y tu contraseña.'],
                'de' => ['Wie ändere ich meine Kontodaten?', 'Öffnen Sie im Menü den Bereich „Einstellungen“, um Ihre persönlichen Daten und Ihr Passwort zu aktualisieren.'],
                'pt' => ['Como altero os dados da minha conta?', 'Aceda à secção «Definições» do menu para atualizar os seus dados pessoais e a sua palavra-passe.'],
                'it' => ['Come modifico i dati del mio account?', 'Vai alla sezione «Impostazioni» del menu per aggiornare i tuoi dati personali e la tua password.'],
                'nl' => ['Hoe wijzig ik mijn accountgegevens?', 'Ga in het menu naar ‘Instellingen’ om je persoonlijke gegevens en je wachtwoord bij te werken.'],
                'hu' => ['Hogyan módosíthatom a fiókom adatait?', 'Nyissa meg a menü „Beállítások” rovatát a személyes adatai és a jelszava frissítéséhez.'],
            ],
            [
                'fr' => ['Comment demander une aide personnalisée ?', 'Utilisez le bouton de discussion ci-contre. Décrivez votre besoin et, si nécessaire, indiquez l’annonce concernée pour un traitement plus rapide.'],
                'en' => ['How do I request personal assistance?', 'Use the chat button next to this section. Describe what you need and, if relevant, mention the listing concerned for faster handling.'],
                'es' => ['¿Cómo solicito ayuda personalizada?', 'Utiliza el botón de chat de al lado. Describe lo que necesitas y, si procede, indica el anuncio en cuestión para una gestión más rápida.'],
                'de' => ['Wie fordere ich persönliche Unterstützung an?', 'Nutzen Sie die Chat-Schaltfläche nebenan. Beschreiben Sie Ihr Anliegen und nennen Sie gegebenenfalls die betreffende Anzeige, damit wir schneller helfen können.'],
                'pt' => ['Como peço ajuda personalizada?', 'Utilize o botão de conversa ao lado. Descreva o que precisa e, se for o caso, indique o anúncio em causa para um tratamento mais rápido.'],
                'it' => ['Come richiedo un’assistenza personalizzata?', 'Usa il pulsante della chat qui accanto. Descrivi di cosa hai bisogno e, se necessario, indica l’annuncio interessato per una gestione più rapida.'],
                'nl' => ['Hoe vraag ik persoonlijke hulp aan?', 'Gebruik de chatknop hiernaast. Beschrijf waarmee we je kunnen helpen en vermeld zo nodig de betreffende advertentie voor een snellere afhandeling.'],
                'hu' => ['Hogyan kérhetek személyre szabott segítséget?', 'Használja a mellette található csevegés gombot. Írja le, mire van szüksége, és ha szükséges, adja meg az érintett hirdetést a gyorsabb ügyintézés érdekében.'],
            ],
        ],
        Faq::AUDIENCE_AGENCY => [
            [
                'fr' => ['Comment publier une nouvelle annonce ?', 'Cliquez sur « Déposer une annonce » dans le menu principal, choisissez le type de bien, ajoutez vos photos et validez les informations essentielles.'],
                'en' => ['How do I publish a new listing?', 'Click “Post a listing” in the main menu, choose the property type, add your photos and confirm the key information.'],
                'es' => ['¿Cómo publico un nuevo anuncio?', 'Haz clic en «Publicar un anuncio» en el menú principal, elige el tipo de inmueble, añade tus fotos y valida la información esencial.'],
                'de' => ['Wie veröffentliche ich eine neue Anzeige?', 'Klicken Sie im Hauptmenü auf „Anzeige aufgeben“, wählen Sie die Immobilienart, fügen Sie Ihre Fotos hinzu und bestätigen Sie die wichtigsten Angaben.'],
                'pt' => ['Como publico um novo anúncio?', 'Clique em «Publicar um anúncio» no menu principal, escolha o tipo de imóvel, adicione as suas fotos e valide as informações essenciais.'],
                'it' => ['Come pubblico un nuovo annuncio?', 'Clicca su «Pubblica un annuncio» nel menu principale, scegli il tipo di immobile, aggiungi le foto e conferma le informazioni essenziali.'],
                'nl' => ['Hoe plaats ik een nieuwe advertentie?', 'Klik in het hoofdmenu op „Advertentie plaatsen”, kies het type woning, voeg je foto’s toe en bevestig de belangrijkste gegevens.'],
                'hu' => ['Hogyan tehetek közzé új hirdetést?', 'Kattintson a főmenüben a „Hirdetés feladása” gombra, válassza ki az ingatlan típusát, adja hozzá a fotóit, és erősítse meg a legfontosabb adatokat.'],
            ],
            [
                'fr' => ['Où retrouver mes messages avec les acheteurs ?', 'Vos échanges sont disponibles dans la rubrique « Messagerie » du menu latéral. Vous recevez aussi une notification à chaque nouveau message.'],
                'en' => ['Where can I find my messages with buyers?', 'Your conversations are available in the “Inbox” section of the side menu. You also receive a notification for each new message.'],
                'es' => ['¿Dónde encuentro mis mensajes con los compradores?', 'Tus conversaciones están disponibles en la sección «Mensajería» del menú lateral. También recibes una notificación con cada mensaje nuevo.'],
                'de' => ['Wo finde ich meine Nachrichten mit Käufern?', 'Ihre Unterhaltungen finden Sie im Bereich „Nachrichten“ des Seitenmenüs. Bei jeder neuen Nachricht erhalten Sie außerdem eine Benachrichtigung.'],
                'pt' => ['Onde encontro as minhas mensagens com os compradores?', 'As suas conversas estão disponíveis na secção «Mensagens» do menu lateral. Também recebe uma notificação a cada nova mensagem.'],
                'it' => ['Dove trovo i miei messaggi con gli acquirenti?', 'Le tue conversazioni sono disponibili nella sezione «Messaggi» del menu laterale. Ricevi anche una notifica per ogni nuovo messaggio.'],
                'nl' => ['Waar vind ik mijn berichten met kopers?', 'Je gesprekken staan in de rubriek „Berichten” van het zijmenu. Je ontvangt ook een melding bij elk nieuw bericht.'],
                'hu' => ['Hol találom a vevőkkel folytatott üzeneteimet?', 'Beszélgetései az oldalsó menü „Üzenetek” rovatában érhetők el. Minden új üzenetről értesítést is kap.'],
            ],
            [
                'fr' => ['Comment modifier mon abonnement ou mes factures ?', 'Allez dans « Mon compte » puis « Options & abonnements » ou « Mes factures » pour gérer vos offres, vos prélèvements et vos justificatifs.'],
                'en' => ['How do I change my subscription or invoices?', 'Go to “My account”, then “Options & subscriptions” or “My invoices” to manage your plans, direct debits and receipts.'],
                'es' => ['¿Cómo modifico mi suscripción o mis facturas?', 'Ve a «Mi cuenta» y luego a «Opciones y suscripciones» o «Mis facturas» para gestionar tus ofertas, domiciliaciones y justificantes.'],
                'de' => ['Wie ändere ich mein Abonnement oder meine Rechnungen?', 'Gehen Sie zu „Mein Konto“ und dann zu „Optionen & Abonnements“ oder „Meine Rechnungen“, um Ihre Angebote, Lastschriften und Belege zu verwalten.'],
                'pt' => ['Como altero a minha subscrição ou as minhas faturas?', 'Aceda a «A minha conta» e depois a «Opções e subscrições» ou «As minhas faturas» para gerir as suas ofertas, débitos diretos e comprovativos.'],
                'it' => ['Come modifico il mio abbonamento o le mie fatture?', 'Vai su «Il mio account» e poi su «Opzioni e abbonamenti» o «Le mie fatture» per gestire offerte, addebiti e giustificativi.'],
                'nl' => ['Hoe wijzig ik mijn abonnement of mijn facturen?', 'Ga naar „Mijn account” en daarna naar „Opties & abonnementen” of „Mijn facturen” om je aanbiedingen, incasso’s en bewijsstukken te beheren.'],
                'hu' => ['Hogyan módosíthatom az előfizetésemet vagy a számláimat?', 'Lépjen a „Fiókom”, majd az „Opciók és előfizetések” vagy a „Számláim” menüpontra az ajánlatai, a beszedések és az igazolások kezeléséhez.'],
            ],
            [
                'fr' => ['Comment demander une aide personnalisée ?', 'Utilisez le bouton de chat ci-contre. Décrivez votre besoin et précisez l’annonce concernée pour faciliter la prise en charge.'],
                'en' => ['How do I request personal assistance?', 'Use the chat button opposite. Describe your need and specify the listing concerned so we can help you faster.'],
                'es' => ['¿Cómo solicito ayuda personalizada?', 'Utiliza el botón de chat de al lado. Describe tu necesidad e indica el anuncio afectado para facilitar la atención.'],
                'de' => ['Wie fordere ich persönliche Unterstützung an?', 'Nutzen Sie den Chat-Button nebenan. Beschreiben Sie Ihr Anliegen und nennen Sie die betreffende Anzeige, damit wir Ihnen schneller helfen können.'],
                'pt' => ['Como peço ajuda personalizada?', 'Utilize o botão de chat ao lado. Descreva a sua necessidade e indique o anúncio em causa para facilitar o atendimento.'],
                'it' => ['Come richiedo un aiuto personalizzato?', 'Usa il pulsante della chat qui accanto. Descrivi la tua esigenza e indica l’annuncio interessato per facilitare l’assistenza.'],
                'nl' => ['Hoe vraag ik persoonlijke hulp aan?', 'Gebruik de chatknop hiernaast. Beschrijf je vraag en vermeld de betreffende advertentie zodat we je sneller kunnen helpen.'],
                'hu' => ['Hogyan kérhetek személyre szabott segítséget?', 'Használja a mellette található csevegés gombot. Írja le, mire van szüksége, és adja meg az érintett hirdetést a gyorsabb ügyintézés érdekében.'],
            ],
        ],
    ];

    public function load(ObjectManager $manager): void
    {
        $repository = $manager->getRepository(Faq::class);

        foreach (self::FAQS as $audience => $questions) {
            foreach ($questions as $index => $translations) {
                $position = $index + 1;
                $faq = $repository->findOneBy(['audience' => $audience, 'position' => $position]);

                if (!$faq instanceof Faq) {
                    $faq = (new Faq())->setAudience($audience)->setPosition($position);
                    $manager->persist($faq);
                }

                foreach ($translations as $locale => [$question, $answer]) {
                    $translation = $faq->translate($locale, false);
                    $translation->setQuestion($question);
                    $translation->setAnswer($answer);
                }

                $faq->mergeNewTranslations();
            }
        }

        $manager->flush();
    }
}
