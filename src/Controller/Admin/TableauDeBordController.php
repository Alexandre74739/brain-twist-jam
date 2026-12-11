<?php

namespace App\Controller\Admin;

use App\Repository\DocumentEquipeRepository;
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
        DocumentEquipeRepository $documents,
    ): Response {
        $maintenant = new \DateTimeImmutable();
        $edition = $editions->trouverEnCours();

        return $this->render('admin/tableau_de_bord.html.twig', [
            'maintenant' => $maintenant,
            'edition' => $edition,
            'editions' => $editions->count(),
            'nombre_evenements' => null === $edition ? 0 : $evenements->count(['edition' => $edition]),
            'a_venir' => null === $edition ? [] : $evenements->listerAVenir($edition, $maintenant, 3),
            'comptes' => $utilisateurs->count(),
            'comptes_semaine' => $utilisateurs->compterInscritsDepuis($maintenant->modify('-7 days')),
            'comptes_non_confirmes' => $utilisateurs->count(['estVerifie' => false]),
            'sans_equipe' => $utilisateurs->count(['estVerifie' => true, 'equipe' => null]),
            'derniers_inscrits' => $utilisateurs->listerDerniersInscrits(3),
            'admins' => $utilisateurs->compterParRole(Role::Admin),
            'jury' => $utilisateurs->compterParRole(Role::Jury),
            'partenaires' => $utilisateurs->compterParRole(Role::Partenaire),
            'liste_partenaires' => $utilisateurs->listerParRoles([Role::Partenaire], 3),
            'redacteurs' => $utilisateurs->listerParRoles([Role::Admin, Role::Jury], 3),
            'equipes' => $equipes->count(),
            'equipes_qui_recrutent' => $equipes->count(['recrute' => true]),
            'dernieres_equipes' => $equipes->listerDernieres(3),
            'documents' => $documents->count(['complet' => true]),
        ]);
    }
}
