<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class JeuController extends AbstractController
{
    #[Route('/jeux', name: 'app_jeux', methods: ['GET'])]
    public function index(): Response
    {
        throw $this->createNotFoundException();
    }
}
