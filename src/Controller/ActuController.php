<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ActuController extends AbstractController
{
    #[Route('/actus', name: 'app_actus', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('actu/index.html.twig');
    }
}
