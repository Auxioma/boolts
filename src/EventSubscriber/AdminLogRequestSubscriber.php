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

namespace App\EventSubscriber;

use App\Entity\Enum\AdminLogAction;
use App\Entity\HomeSlide;
use App\Entity\User;
use App\Security\AdminAuthenticator;
use App\Service\AdminLog\AdminLogger;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\CrudControllerInterface;
use Scheb\TwoFactorBundle\Security\Authentication\Token\TwoFactorTokenInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorAuthenticationEvent;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorAuthenticationEvents;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\RememberMeToken;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Journalise les connexions des administrateurs et chaque page ou action demandée dans /admin.
 */
final class AdminLogRequestSubscriber implements EventSubscriberInterface
{
    /** Appels techniques émis par l'interface pendant la saisie, sans action de l'administrateur. */
    private const array IGNORED_CRUD_ACTIONS = ['autocomplete', 'renderFilters'];

    private const array CRUD_ACTION_LABELS = [
        'index' => 'liste',
        'detail' => 'fiche',
        'new' => 'création',
        'edit' => 'modification',
        'delete' => 'suppression',
        'batchDelete' => 'suppression par lot',
        'deleteBatch' => 'suppression par lot',
        'publishBatch' => 'publication par lot',
        'rejectBatch' => 'refus par lot',
        'importCsv' => 'import CSV',
        'conversation' => 'conversation du service client',
    ];

    private const array ROUTE_LABELS = [
        'admin' => 'tableau de bord',
        'admin_user_document_approve' => 'validation d’un document',
        'admin_user_document_reject' => 'refus d’un document',
        'admin_agency_boost_cancel' => 'annulation d’un boost',
        'admin_agency_boost_refund' => 'remboursement d’un boost',
        'admin_home_slider_index' => 'slider d’accueil',
        'admin_home_slider_new' => 'slider d’accueil, création d’une carte',
        'admin_home_slider_edit' => 'slider d’accueil, carte',
        'admin_home_slider_save' => 'slider d’accueil, enregistrement d’une carte',
        'admin_home_slider_duplicate' => 'slider d’accueil, duplication d’une carte',
        'admin_home_slider_toggle' => 'slider d’accueil, activation / désactivation d’une carte',
        'admin_home_slider_delete' => 'slider d’accueil, suppression d’une carte',
        'admin_home_slider_reorder' => 'slider d’accueil, changement de l’ordre',
        'admin_home_slider_upload' => 'slider d’accueil, envoi d’une image',
    ];

    public function __construct(
        private readonly AdminLogger $adminLogger,
        private readonly Security $security,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
            LoginFailureEvent::class => 'onLoginFailure',
            LogoutEvent::class => 'onLogout',
            TwoFactorAuthenticationEvents::COMPLETE => 'onTwoFactorComplete',
            TwoFactorAuthenticationEvents::FAILURE => 'onTwoFactorFailure',
            KernelEvents::RESPONSE => 'onResponse',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();

        if (!$user instanceof User || !AdminLogger::isAdmin($user)) {
            return;
        }

        $token = $event->getAuthenticatedToken();

        $this->adminLogger->tryLog(AdminLogAction::LOGIN, match (true) {
            $token instanceof TwoFactorTokenInterface => 'Identifiants acceptés, code de double authentification demandé',
            $token instanceof RememberMeToken => 'Reconnexion automatique (session mémorisée)',
            default => 'Connexion réussie',
        }, $user);
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $request = $event->getRequest();

        if (AdminAuthenticator::LOGIN_ROUTE !== $request->attributes->get('_route')) {
            return;
        }

        $exception = $event->getException();

        $this->adminLogger->tryLog(
            AdminLogAction::LOGIN_FAILED,
            'Échec de connexion : '.$this->translator->trans($exception->getMessageKey(), $exception->getMessageData(), 'security', 'fr'),
            adminEmail: $request->getPayload()->getString('email'),
        );
    }

    public function onLogout(LogoutEvent $event): void
    {
        $user = $event->getToken()?->getUser();

        if ($user instanceof User && AdminLogger::isAdmin($user)) {
            $this->adminLogger->tryLog(AdminLogAction::LOGOUT, 'Déconnexion', $user);
        }
    }

    public function onTwoFactorComplete(TwoFactorAuthenticationEvent $event): void
    {
        $user = $event->getToken()->getUser();

        if ($user instanceof User && AdminLogger::isAdmin($user)) {
            $this->adminLogger->tryLog(AdminLogAction::LOGIN, 'Connexion réussie (double authentification validée)', $user);
        }
    }

    public function onTwoFactorFailure(TwoFactorAuthenticationEvent $event): void
    {
        $user = $event->getToken()->getUser();

        if ($user instanceof User && AdminLogger::isAdmin($user)) {
            $this->adminLogger->tryLog(AdminLogAction::LOGIN_FAILED, 'Code de double authentification refusé', $user);
        }
    }

    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();

        if (
            !$event->isMainRequest()
            || !AdminLogger::isAdminPath($request)
            || AdminAuthenticator::LOGIN_ROUTE === $request->attributes->get('_route')
            || \in_array($request->attributes->get(EA::CRUD_ACTION), self::IGNORED_CRUD_ACTIONS, true)
        ) {
            return;
        }

        $user = $this->security->getUser();

        // Les visiteurs non connectés sont renvoyés vers la page de connexion : rien à tracer.
        if (!$user instanceof User) {
            return;
        }

        $statusCode = $event->getResponse()->getStatusCode();
        $action = match (true) {
            Response::HTTP_FORBIDDEN === $statusCode => AdminLogAction::DENIED,
            $request->isMethodSafe() => AdminLogAction::VIEW,
            default => AdminLogAction::ACTION,
        };

        [$entityType, $entityId] = $this->target($request);

        $this->adminLogger->tryLog(
            $action,
            $this->describe($request, $action, $entityType, $entityId),
            $user,
            statusCode: $statusCode,
            entityType: $entityType,
            entityId: $entityId,
        );
    }

    private function describe(Request $request, AdminLogAction $action, ?string $entityType, ?string $entityId): string
    {
        $route = (string) $request->attributes->get('_route');
        $crudAction = (string) $request->attributes->get(EA::CRUD_ACTION);

        return \sprintf(
            '%s : %s%s%s',
            $action->label(),
            self::ROUTE_LABELS[$route] ?? self::CRUD_ACTION_LABELS[$crudAction] ?? $route,
            null !== $entityType ? ' '.$entityType : '',
            null !== $entityId ? ' #'.$entityId : '',
        );
    }

    /**
     * @return array{?string, ?string} type et identifiant de l'élément visé par l'URL
     */
    private function target(Request $request): array
    {
        /** @var array<string, mixed> $params */
        $params = $request->attributes->get('_route_params', []);
        $crudController = $request->attributes->get(EA::CRUD_CONTROLLER_FQCN);

        [$class, $id] = match (true) {
            \is_string($crudController) && is_subclass_of($crudController, CrudControllerInterface::class) => [$crudController::getEntityFqcn(), $params[EA::ENTITY_ID] ?? null],
            isset($params['user']) => [User::class, $params['user']],
            str_starts_with((string) $request->attributes->get('_route'), 'admin_home_slider_') => [HomeSlide::class, $params['id'] ?? null],
            default => [null, null],
        };

        return [
            null !== $class ? new \ReflectionClass($class)->getShortName() : null,
            \is_scalar($id) ? (string) $id : null,
        ];
    }
}
