<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ReglementController extends AbstractController
{
    #[Route('/reglement', name: 'app_reglement', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('reglement/index.html.twig');
    }
}
