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

namespace App\Controller\Dashboard\Visiteur;

use App\Controller\Traits\TranslatesMessages;
use App\Entity\AgencyNotification;
use App\Entity\User;
use App\Repository\AgencyNotificationRepository;
use App\Routing\PublicRoute;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Notifications du particulier : même fonctionnement que côté pro
 * (entité AgencyNotification, rattachée à l'utilisateur).
 */
#[IsGranted('ROLE_USER')]
final class NotificationsController extends AbstractController
{
    use TranslatesMessages;

    /**
     * Nombre maximum de notifications affichées sur la page.
     */
    private const FEED_LIMIT = 100;

    #[Route(PublicRoute::PREFIX.'/dashboard/user/notifications', name: 'app_dashboard_visiteur_notifications', requirements: PublicRoute::REQUIREMENTS, methods: ['GET'])]
    public function index(AgencyNotificationRepository $notificationRepository): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('dashboard/visiteur/notifications/index.html.twig', [
            'notifications' => $notificationRepository->findLatestForAgency($user, self::FEED_LIMIT),
            'unreadCount' => $notificationRepository->countUnreadForAgency($user),
        ]);
    }

    /**
     * Passe une notification de l'utilisateur courant en « lue » (appel AJAX
     * déclenché au survol de la carte).
     */
    #[Route(PublicRoute::PREFIX.'/dashboard/user/notifications/{id<\d+>}/lue', name: 'app_dashboard_visiteur_notifications_mark_read', requirements: PublicRoute::REQUIREMENTS, methods: ['POST'])]
    public function markAsRead(
        AgencyNotification $notification,
        Request $request,
        AgencyNotificationRepository $notificationRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user instanceof User || $notification->getAgency()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('user_notification_read', (string) $request->headers->get('X-CSRF-TOKEN'))) {
            return $this->json(['success' => false, 'message' => $this->t('api.error.invalid_csrf')], 403);
        }

        if (!$notification->isRead()) {
            $notification->markAsRead();
            $entityManager->flush();
        }

        return $this->json([
            'success' => true,
            'unreadCount' => $notificationRepository->countUnreadForAgency($user),
        ]);
    }
}
