<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\NouveauMotDePasseType;
use App\Profil\GestionCompte;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class MotDePasseObligatoireController extends AbstractController
{
    #[Route('/mot-de-passe/a-changer', name: 'app_mot_de_passe_obligatoire', methods: ['GET', 'POST'])]
    public function changer(Request $request, #[CurrentUser] Utilisateur $utilisateur, GestionCompte $gestionCompte): Response
    {
        if (!$utilisateur->doitChangerMotDePasse()) {
            return $this->redirectToRoute('app_home');
        }

        $formulaire = $this->createForm(NouveauMotDePasseType::class);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $motDePasse = $formulaire->get('motDePasse')->getData();

            if ($gestionCompte->estLeMotDePasseActuel($utilisateur, $motDePasse)) {
                $formulaire->get('motDePasse')->get('first')->addError(new FormError('Choisis un mot de passe différent de celui qui t\'a été donné.'));
            } else {
                $gestionCompte->changerMotDePasse($utilisateur, $motDePasse);
                $this->addFlash('succes', 'Ton mot de passe est changé. Bienvenue sur la Brain Twist Jam !');

                return $this->redirectToRoute('app_home', status: Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('compte/mot_de_passe_obligatoire.html.twig', [
            'formulaire' => $formulaire,
        ], new Response(status: $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }
}
