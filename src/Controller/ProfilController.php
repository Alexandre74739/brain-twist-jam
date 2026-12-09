<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ProfilController extends AbstractController
{
    #[Route('/profil', name: 'app_profil', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('profil/index.html.twig');
    }

    #[Route('/profil/parametres', name: 'app_profil_parametres', methods: ['GET'])]
    public function parametres(): Response
    {
        return $this->render('profil/parametres.html.twig');
    }

    #[Route('/profil/equipe', name: 'app_profil_equipe', methods: ['GET'])]
    public function equipe(): Response
    {
        throw $this->createNotFoundException();
    }

    #[Route('/profil/jeu', name: 'app_profil_jeu', methods: ['GET'])]
    public function jeu(): Response
    {
        throw $this->createNotFoundException();
    }
}
