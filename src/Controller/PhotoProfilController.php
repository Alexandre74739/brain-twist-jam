<?php

namespace App\Controller;

use App\Repository\PhotoProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class PhotoProfilController extends AbstractController
{
    #[Route('/photos-profil/{id}', name: 'app_photo_profil', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function afficher(int $id, PhotoProfilRepository $photos): Response
    {
        $photo = $photos->trouverPour($id) ?? throw $this->createNotFoundException();

        $reponse = new Response($photo->getContenu(), Response::HTTP_OK, [
            'Content-Type' => $photo->getTypeMime(),
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $reponse->setPrivate();
        $reponse->setMaxAge(31536000);
        $reponse->setImmutable();

        return $reponse;
    }
}
