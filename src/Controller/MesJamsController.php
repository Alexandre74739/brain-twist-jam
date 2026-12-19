<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Jam\AnneeJam;
use App\Jam\CalendrierJam;
use App\Jam\HistoriqueJams;
use App\Security\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class MesJamsController extends AbstractController
{
    #[Route('/profil/jams', name: 'app_profil_jams', methods: ['GET'])]
    public function index(
        #[CurrentUser] Utilisateur $utilisateur,
        HistoriqueJams $historiqueJams,
        CalendrierJam $calendrier,
    ): Response {
        $edition = $calendrier->edition();
        $historique = $historiqueJams->de($utilisateur);
        $anneesArchivees = array_map(static fn (AnneeJam $annee) => $annee->getAnnee(), $historique);

        return $this->render('mes_jams/index.html.twig', [
            'edition' => null !== $edition && !\in_array($edition->annee, $anneesArchivees, true) ? $edition : null,
            'roles' => array_values(array_filter(Role::cases(), $utilisateur->aLeRole(...))),
            'historique' => $historique,
        ]);
    }
}
