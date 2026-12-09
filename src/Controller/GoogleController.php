<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\InscriptionType;
use App\Security\ConnexionGoogle;
use App\Security\GoogleAuthenticator;
use App\Security\ProfilGoogle;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GoogleController extends AbstractController
{
    #[Route('/connexion/google', name: 'app_google', methods: ['GET'])]
    public function connecter(ClientRegistry $clientRegistry): RedirectResponse
    {
        return $clientRegistry->getClient('google')->redirect(['openid', 'email', 'profile'], []);
    }

    #[Route('/connexion/google/retour', name: 'app_google_retour', methods: ['GET'])]
    public function retour(): RedirectResponse
    {
        return $this->redirectToRoute('app_login');
    }

    #[Route('/inscription/google', name: 'app_inscription_google', methods: ['GET', 'POST'])]
    public function inscrire(Request $request, ConnexionGoogle $connexionGoogle, Security $security): Response
    {
        $profil = $request->getSession()->get(GoogleAuthenticator::SESSION_PROFIL);

        if (!$profil instanceof ProfilGoogle) {
            return $this->redirectToRoute('app_register');
        }

        $utilisateur = (new Utilisateur())
            ->setEmail($profil->email)
            ->setPrenom($profil->prenom)
            ->setNom($profil->nom);
        $formulaire = $this->createForm(InscriptionType::class, $utilisateur, ['avec_google' => true]);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $connexionGoogle->inscrire($utilisateur, $profil);
            $request->getSession()->remove(GoogleAuthenticator::SESSION_PROFIL);
            $security->login($utilisateur, GoogleAuthenticator::class, 'main');

            return $this->redirectToRoute('app_profil');
        }

        return $this->render('compte/inscription_google.html.twig', [
            'formulaire' => $formulaire,
            'email' => $profil->email,
        ]);
    }
}
