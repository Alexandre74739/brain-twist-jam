<?php

namespace App\Controller;

use App\Form\AdresseEmailType;
use App\Form\NouveauMotDePasseType;
use App\Security\ReinitialisationMotDePasse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\ResetPassword\Controller\ResetPasswordControllerTrait;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;

final class MotDePasseController extends AbstractController
{
    use ResetPasswordControllerTrait;

    #[Route('/mot-de-passe-oublie', name: 'app_mot_de_passe_oublie', methods: ['GET', 'POST'])]
    public function demander(Request $request, ReinitialisationMotDePasse $reinitialisation, RateLimiterFactoryInterface $motDePasseOublieLimiter): Response
    {
        $formulaire = $this->createForm(AdresseEmailType::class);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && !$motDePasseOublieLimiter->create($request->getClientIp())->consume()->isAccepted()) {
            $this->addFlash('erreur', 'Trop de demandes depuis ta connexion. Réessaie dans quelques minutes.');

            return $this->redirectToRoute('app_mot_de_passe_oublie');
        }

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $reinitialisation->demander($formulaire->get('email')->getData());

            return $this->redirectToRoute('app_mot_de_passe_envoye');
        }

        return $this->render('compte/mot_de_passe_oublie.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }

    #[Route('/mot-de-passe-oublie/verifie-tes-mails', name: 'app_mot_de_passe_envoye', methods: ['GET'])]
    public function envoye(): Response
    {
        return $this->render('compte/mot_de_passe_envoye.html.twig');
    }

    #[Route('/mot-de-passe/nouveau/{jeton}', name: 'app_reinitialiser', methods: ['GET', 'POST'])]
    public function reinitialiser(Request $request, ReinitialisationMotDePasse $reinitialisation, ?string $jeton = null): Response
    {
        if (null !== $jeton) {
            $this->storeTokenInSession($jeton);

            return $this->redirectToRoute('app_reinitialiser');
        }

        $jeton = $this->getTokenFromSession();

        if (null === $jeton) {
            return $this->redirectToRoute('app_mot_de_passe_oublie');
        }

        try {
            $utilisateur = $reinitialisation->utilisateurPourJeton($jeton);
        } catch (ResetPasswordExceptionInterface) {
            $this->cleanSessionAfterReset();
            $this->addFlash('erreur', 'Ce lien a expiré ou n\'est pas valable. Demande un nouveau lien.');

            return $this->redirectToRoute('app_mot_de_passe_oublie');
        }

        $formulaire = $this->createForm(NouveauMotDePasseType::class);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $reinitialisation->reinitialiser($jeton, $utilisateur, $formulaire->get('motDePasse')->getData());
            $this->cleanSessionAfterReset();
            $this->addFlash('succes', 'Ton mot de passe est changé. Tu peux te connecter.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('compte/reinitialiser.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }
}
