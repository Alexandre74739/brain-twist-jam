<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class AideController extends AbstractController
{
    #[Route('/aide', name: 'app_aide', methods: ['GET'])]
    public function index(): Response
    {
        throw $this->createNotFoundException();
    }
}
