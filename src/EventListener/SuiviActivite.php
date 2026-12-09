<?php

namespace App\EventListener;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

final readonly class SuiviActivite
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[AsEventListener]
    public function enregistrerConnexion(LoginSuccessEvent $event): void
    {
        $utilisateur = $event->getUser();

        if (!$utilisateur instanceof Utilisateur) {
            return;
        }

        $utilisateur->marquerActif();
        $this->entityManager->flush();
    }
}
