<?php

namespace App\Controller\Admin;

use App\Admin\Periode;
use App\Admin\StatistiquesInscriptions;
use App\Repository\ActuRepository;
use App\Repository\EditionRepository;
use App\Repository\EquipeRepository;
use App\Repository\EvenementPlanningRepository;
use App\Repository\UtilisateurRepository;
use App\Security\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class TableauDeBordController extends AbstractController
{
    #[Route('/admin', name: 'app_admin', methods: ['GET'])]
    public function index(
        UtilisateurRepository $utilisateurs,
        EquipeRepository $equipes,
        EditionRepository $editions,
        EvenementPlanningRepository $evenements,
        StatistiquesInscriptions $statistiques,
        ActuRepository $actus,
    ): Response {
        $maintenant = new \DateTimeImmutable();
        $edition = $editions->trouverEnCours();

        return $this->render('admin/tableau_de_bord.html.twig', [
            'maintenant' => $maintenant,
            'edition' => $edition,
            'nombre_evenements' => null === $edition ? 0 : $evenements->count(['edition' => $edition]),
            'a_venir' => null === $edition ? [] : $evenements->listerAVenir($edition, $maintenant, 3),
            'actus_en_attente' => $actus->listerEnAttente(),
            'comptes_non_confirmes' => $utilisateurs->count(['estVerifie' => false]),
            'derniers_inscrits' => $utilisateurs->listerDerniersInscrits(3),
            'liste_partenaires' => $utilisateurs->listerParRoles([Role::Partenaire], 3),
            'dernieres_equipes' => $equipes->listerDernieres(3),
            'stats' => $statistiques->calculer(Periode::Mois, [], $maintenant),
        ]);
    }
}
