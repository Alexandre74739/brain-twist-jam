<?php

namespace App\Controller\Admin;

use App\Repository\EquipeRepository;
use App\Repository\UtilisateurRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class TableauDeBordController extends AbstractController
{
    #[Route('/admin', name: 'app_admin', methods: ['GET'])]
    public function index(UtilisateurRepository $utilisateurs, EquipeRepository $equipes): Response
    {
        return $this->render('admin/tableau_de_bord.html.twig', [
            'comptes' => $utilisateurs->count(),
            'comptes_non_confirmes' => $utilisateurs->count(['estVerifie' => false]),
            'equipes' => $equipes->count(),
        ]);
    }
}
