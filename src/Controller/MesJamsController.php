<?php

namespace App\Controller;

use App\Entity\Participation;
use App\Entity\Utilisateur;
use App\Repository\ParticipationRepository;
use App\Security\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(Role::PARTICIPANT)]
final class MesJamsController extends AbstractController
{
    #[Route('/profil/jams', name: 'app_profil_jams', methods: ['GET'])]
    public function index(
        #[CurrentUser] Utilisateur $utilisateur,
        ParticipationRepository $participations,
        #[Autowire('%app.date_lancement%')] string $dateLancement,
    ): Response {
        $lancement = new \DateTimeImmutable($dateLancement);
        $historique = $participations->historique($utilisateur);
        $anneesArchivees = array_map(static fn (Participation $participation) => $participation->getAnnee(), $historique);

        return $this->render('mes_jams/index.html.twig', [
            'lancement' => $lancement,
            'edition_en_cours' => !\in_array((int) $lancement->format('Y'), $anneesArchivees, true),
            'historique' => $historique,
        ]);
    }
}
