<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AccountController extends AbstractController
{
    #[Route('/connexion', name: 'app_login', methods: ['GET'])]
    public function login(): Response
    {
        throw $this->createNotFoundException('La connexion n\'est pas encore disponible.');
    }

    #[Route('/inscription', name: 'app_register', methods: ['GET'])]
    public function register(): Response
    {
        throw $this->createNotFoundException('L\'inscription n\'est pas encore disponible.');
    }
}
