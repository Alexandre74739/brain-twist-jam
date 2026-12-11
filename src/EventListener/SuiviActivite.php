<?php

namespace App\EventListener;

use App\Entity\Utilisateur;
use App\Repository\StatistiqueQuotidienneRepository;
use App\Statistiques\Indicateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

final readonly class SuiviActivite
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private StatistiqueQuotidienneRepository $statistiques,
        private Security $security,
    ) {
    }

    #[AsEventListener]
    public function enregistrerConnexion(LoginSuccessEvent $event): void
    {
        $utilisateur = $event->getUser();

        if ($utilisateur instanceof Utilisateur) {
            $this->marquerActif($utilisateur, true);
        }
    }

    #[AsEventListener]
    public function enregistrerVisite(RequestEvent $event): void
    {
        $utilisateur = $this->security->getUser();

        if ($event->isMainRequest() && $utilisateur instanceof Utilisateur) {
            $this->marquerActif($utilisateur, false);
        }
    }

    private function marquerActif(Utilisateur $utilisateur, bool $connexion): void
    {
        $paris = new \DateTimeZone('Europe/Paris');
        $premiereVisiteDuJour = $utilisateur->getDerniereActiviteLe()->setTimezone($paris)->format('Y-m-d') !== (new \DateTimeImmutable('now', $paris))->format('Y-m-d');

        if (!$connexion && !$premiereVisiteDuJour) {
            return;
        }

        $utilisateur->marquerActif();
        $this->entityManager->flush();

        if ($premiereVisiteDuJour) {
            $this->statistiques->compter(Indicateur::Connexions);
        }
    }
}
