<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\AdresseEmailType;
use App\Form\InscriptionType;
use App\Repository\UtilisateurRepository;
use App\Security\ConfirmationEmail;
use App\Security\Inscription;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

final class AccountController extends AbstractController
{
    #[Route('/connexion', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_profil');
        }

        return $this->render('compte/connexion.html.twig', [
            'dernier_email' => $authenticationUtils->getLastUsername(),
            'erreur' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/inscription', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request, Inscription $inscription, RateLimiterFactoryInterface $inscriptionLimiter): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_profil');
        }

        $utilisateur = new Utilisateur();
        $formulaire = $this->createForm(InscriptionType::class, $utilisateur);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && !$inscriptionLimiter->create($request->getClientIp())->consume()->isAccepted()) {
            $this->addFlash('erreur', 'Trop de tentatives d\'inscription depuis ta connexion. Réessaie dans un moment.');

            return $this->redirectToRoute('app_register');
        }

        if ($formulaire->isSubmitted() && '' !== (string) $formulaire->get('siteWeb')->getData()) {
            return $this->redirectToRoute('app_inscription_envoyee');
        }

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $inscription->inscrire($utilisateur, $formulaire->get('motDePasse')->getData());

            return $this->redirectToRoute('app_inscription_envoyee');
        }

        return $this->render('compte/inscription.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }

    #[Route('/inscription/verifie-tes-mails', name: 'app_inscription_envoyee', methods: ['GET'])]
    public function inscriptionEnvoyee(): Response
    {
        return $this->render('compte/inscription_envoyee.html.twig');
    }

    #[Route('/inscription/confirmer', name: 'app_verifier_email', methods: ['GET'])]
    public function verifierEmail(
        Request $request,
        UtilisateurRepository $utilisateurRepository,
        ConfirmationEmail $confirmationEmail,
        #[MapQueryParameter] ?int $id = null,
    ): Response {
        $utilisateur = null === $id ? null : $utilisateurRepository->find($id);

        if (null === $utilisateur) {
            $this->addFlash('erreur', 'Ce lien de confirmation n\'est pas valable. Demande un nouveau lien.');

            return $this->redirectToRoute('app_renvoyer_confirmation');
        }

        if ($utilisateur->estVerifie()) {
            $this->addFlash('succes', 'Ton adresse e-mail est déjà confirmée. Tu peux te connecter.');

            return $this->redirectToRoute('app_login');
        }

        try {
            $confirmationEmail->confirmer($request, $utilisateur);
        } catch (VerifyEmailExceptionInterface) {
            $this->addFlash('erreur', 'Ce lien de confirmation a expiré ou n\'est pas valable. Demande un nouveau lien.');

            return $this->redirectToRoute('app_renvoyer_confirmation');
        }

        $this->addFlash('succes', 'Ton adresse e-mail est confirmée. Bienvenue dans la Brain Twist Jam ! Tu peux te connecter.');

        return $this->redirectToRoute('app_login');
    }

    #[Route('/inscription/renvoyer', name: 'app_renvoyer_confirmation', methods: ['GET', 'POST'])]
    public function renvoyerConfirmation(
        Request $request,
        UtilisateurRepository $utilisateurRepository,
        ConfirmationEmail $confirmationEmail,
        RateLimiterFactoryInterface $renvoiConfirmationLimiter,
    ): Response {
        $formulaire = $this->createForm(AdresseEmailType::class);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            if (!$renvoiConfirmationLimiter->create($request->getClientIp())->consume()->isAccepted()) {
                $this->addFlash('erreur', 'Trop de demandes. Réessaie dans quelques minutes.');

                return $this->redirectToRoute('app_renvoyer_confirmation');
            }

            $utilisateur = $utilisateurRepository->trouverParEmail($formulaire->get('email')->getData());

            if (null !== $utilisateur && !$utilisateur->estVerifie()) {
                $confirmationEmail->envoyer($utilisateur);
            }

            return $this->redirectToRoute('app_inscription_envoyee');
        }

        return $this->render('compte/renvoyer_confirmation.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }
}
