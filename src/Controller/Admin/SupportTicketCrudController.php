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

use App\Entity\Enum\SupportTicketStatus;
use App\Entity\Support\SupportTicket;
use App\Entity\User;
use App\Repository\Support\SupportMessageRepository;
use App\Service\Support\SupportTicketManager;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Back-office : tickets « Service client » ouverts par les agences et les particuliers.
 *
 * L'administrateur lit la discussion, répond, et peut fermer (ou rouvrir) le ticket.
 *
 * @extends AbstractCrudController<SupportTicket>
 */
class SupportTicketCrudController extends AbstractCrudController
{
    private const array STATUS_CHOICES = [
        'Ouvert' => SupportTicketStatus::OPEN,
        'Fermé' => SupportTicketStatus::CLOSED,
    ];

    public function __construct(
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return SupportTicket::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Ticket service client')
            ->setEntityLabelInPlural('Tickets service client')
            ->setPageTitle(Crud::PAGE_INDEX, 'Service client')
            ->setDefaultSort(['lastMessageAt' => 'DESC', 'id' => 'DESC'])
            ->setSearchFields(['id', 'lastMessagePreview', 'agence.entreprise', 'agence.nom', 'agence.prenom', 'agence.email']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $conversation = Action::new('conversation', 'Ouvrir la discussion', 'fa fa-comments')
            ->linkToCrudAction('conversation');

        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $conversation);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('status', 'Statut')->setChoices(array_map(static fn (SupportTicketStatus $status): string => $status->value, self::STATUS_CHOICES)));
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'N°');
        yield AssociationField::new('agence', 'Demandeur')
            ->formatValue(static fn ($value, SupportTicket $ticket): string => self::agencyLabel($ticket->getAgence()));
        yield TextField::new('requesterType', 'Type')
            ->setVirtual(true)
            ->setSortable(false)
            ->formatValue(static fn ($value, SupportTicket $ticket): string => self::requesterType($ticket->getAgence()));
        yield ChoiceField::new('status', 'Statut')
            ->setChoices(self::STATUS_CHOICES)
            ->renderAsBadges([
                SupportTicketStatus::OPEN->value => 'success',
                SupportTicketStatus::CLOSED->value => 'secondary',
            ]);
        yield TextField::new('lastMessagePreview', 'Dernier message');
        yield DateTimeField::new('lastMessageAt', 'Dernière activité');
        yield IntegerField::new('unreadForAdminCount', 'Non lus')->setSortable(false);
    }

    /**
     * Discussion d'un ticket : affichage (GET), réponse / fermeture / réouverture (POST).
     */
    #[AdminRoute('/{entityId}/conversation', name: 'conversation', options: ['methods' => ['GET', 'POST']])]
    public function conversation(
        AdminContext $context,
        Request $request,
        SupportTicketManager $supportTicketManager,
        SupportMessageRepository $messageRepository,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $ticket = $context->getEntity()->getInstance();

        if (!$ticket instanceof SupportTicket) {
            throw $this->createNotFoundException();
        }

        $conversationUrl = $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction('conversation')
            ->setEntityId($ticket->getId())
            ->generateUrl();

        if ($request->isMethod('POST')) {
            $admin = $this->getUser();

            if (!$this->isCsrfTokenValid('support_ticket_'.$ticket->getId(), $request->request->getString('_token'))) {
                $this->addFlash('danger', 'Jeton CSRF invalide, veuillez réessayer.');
            } elseif (!$admin instanceof User) {
                throw $this->createAccessDeniedException();
            } else {
                match ($request->request->getString('operation')) {
                    'reply' => $this->handleReply($supportTicketManager, $ticket, $admin, $request->request->getString('content')),
                    'close' => $this->handleStatus($supportTicketManager, $ticket, true),
                    'reopen' => $this->handleStatus($supportTicketManager, $ticket, false),
                    default => null,
                };
            }

            return $this->redirect($conversationUrl);
        }

        $messageRepository->markAsRead($ticket, true);

        return $this->render('admin/support/conversation.html.twig', [
            'ticket' => $ticket,
            'agency_label' => self::agencyLabel($ticket->getAgence()),
            'messages' => $messageRepository->findForTicket($ticket),
            'conversation_url' => $conversationUrl,
            'back_to_index_url' => $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::INDEX)
                ->unset('entityId')
                ->generateUrl(),
        ]);
    }

    private function handleReply(SupportTicketManager $manager, SupportTicket $ticket, User $admin, string $content): void
    {
        $errors = $manager->reply($ticket, $admin, true, $content);

        foreach ($errors as $error) {
            $this->addFlash('danger', $error);
        }

        if ([] === $errors) {
            $this->addFlash('success', 'Réponse envoyée.');
        }
    }

    private function handleStatus(SupportTicketManager $manager, SupportTicket $ticket, bool $close): void
    {
        if ($close) {
            $manager->close($ticket);
            $this->addFlash('success', 'Le ticket a été fermé.');

            return;
        }

        $manager->reopen($ticket);
        $this->addFlash('success', 'Le ticket a été rouvert.');
    }

    /**
     * Libellé du demandeur : entreprise (agence) ou prénom nom (particulier), suivi de l'e-mail.
     */
    private static function agencyLabel(?User $agence): string
    {
        if (null === $agence) {
            return '—';
        }

        $name = \in_array('ROLE_AGENCE', $agence->getRoles(), true)
            ? mb_trim((string) $agence->getEntreprise())
            : mb_trim($agence->getPrenom().' '.$agence->getNom());

        return '' === $name
            ? (string) $agence->getEmail()
            : $name.' ('.$agence->getEmail().')';
    }

    private static function requesterType(?User $user): string
    {
        if (null === $user) {
            return '—';
        }

        return \in_array('ROLE_AGENCE', $user->getRoles(), true) ? 'Agence' : 'Particulier';
    }
}
