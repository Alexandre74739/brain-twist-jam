<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        #[Autowire('%app.date_lancement%')] string $dateLancement,
    ): Response {
        return $this->render('home/index.html.twig', [
            'date_lancement' => $dateLancement,
        ]);
    }
}
