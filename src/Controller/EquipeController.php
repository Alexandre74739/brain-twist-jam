<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class EquipeController extends AbstractController
{
    #[Route('/equipes', name: 'app_equipes', methods: ['GET'])]
    public function index(): Response
    {
        throw $this->createNotFoundException();
    }
}
