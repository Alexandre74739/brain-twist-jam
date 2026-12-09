<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\PhotoProfilType;
use App\Profil\GestionPhoto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ProfilController extends AbstractController
{
    #[Route('/profil', name: 'app_profil', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('profil/index.html.twig', [
            'formulaire_photo' => $this->createFormulairePhoto(),
        ]);
    }

    #[Route('/profil/photo', name: 'app_profil_photo', methods: ['POST'])]
    public function changerPhoto(Request $request, #[CurrentUser] Utilisateur $utilisateur, GestionPhoto $gestionPhoto): Response
    {
        $formulaire = $this->createFormulairePhoto();
        $formulaire->handleRequest($request);

        if (!$formulaire->isSubmitted()) {
            $this->addFlash('erreur', 'Ton image est trop lourde pour être envoyée.');
        } elseif ($formulaire->isValid()) {
            $gestionPhoto->remplacer($utilisateur, $formulaire->get('photo')->getData());
            $this->addFlash('succes', 'Ta photo de profil est à jour.');
        } else {
            foreach ($formulaire->getErrors(true) as $erreur) {
                $this->addFlash('erreur', $erreur->getMessage());
            }
        }

        return $this->redirectToRoute('app_profil', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/profil/photo/supprimer', name: 'app_profil_photo_supprimer', methods: ['POST'])]
    #[IsCsrfTokenValid('supprimer-photo', tokenKey: '_token')]
    public function supprimerPhoto(#[CurrentUser] Utilisateur $utilisateur, GestionPhoto $gestionPhoto): Response
    {
        $gestionPhoto->supprimer($utilisateur);
        $this->addFlash('succes', 'Ta photo de profil a été supprimée.');

        return $this->redirectToRoute('app_profil', status: Response::HTTP_SEE_OTHER);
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

    private function createFormulairePhoto(): FormInterface
    {
        return $this->createForm(PhotoProfilType::class, options: [
            'action' => $this->generateUrl('app_profil_photo'),
        ]);
    }
}
