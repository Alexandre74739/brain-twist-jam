<?php

namespace App\EventListener;

use App\Entity\Utilisateur;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class ChangementMotDePasseObligatoire
{
    private const array ROUTES_AUTORISEES = ['app_mot_de_passe_obligatoire', 'app_photo_profil', '_logout_main'];

    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    #[AsEventListener]
    public function rediriger(RequestEvent $event): void
    {
        $route = (string) $event->getRequest()->attributes->get('_route');
        $utilisateur = $this->security->getUser();

        if (!$event->isMainRequest()
            || !$utilisateur instanceof Utilisateur
            || !$utilisateur->doitChangerMotDePasse()
            || '' === $route
            || str_starts_with($route, '_')
            || \in_array($route, self::ROUTES_AUTORISEES, true)
        ) {
            return;
        }

        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_mot_de_passe_obligatoire')));
    }
}
