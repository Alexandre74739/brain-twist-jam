<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Profil\GestionCompte;
use App\Profil\MotifSuppression;
use App\Profil\SuppressionCompte;
use App\Repository\UtilisateurRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

final class SuppressionCompteController extends AbstractController
{
    #[Route('/suppression-compte/confirmer', name: 'app_suppression_compte_confirmer', methods: ['GET', 'POST'])]
    public function confirmer(
        Request $request,
        UtilisateurRepository $utilisateurRepository,
        SuppressionCompte $suppressionCompte,
        GestionCompte $gestionCompte,
        Security $security,
        #[MapQueryParameter] ?int $id = null,
    ): Response {
        $utilisateur = null === $id ? null : $utilisateurRepository->find($id);

        if (null === $utilisateur) {
            return $this->lienInvalide();
        }

        try {
            $suppressionCompte->verifierLien($request, $utilisateur);
        } catch (VerifyEmailExceptionInterface) {
            return $this->lienInvalide();
        }

        if (!$request->isMethod('POST')) {
            return $this->render('parametres/rgpd/confirmer_suppression.html.twig', [
                'utilisateur' => $utilisateur,
            ]);
        }

        if (!$this->isCsrfTokenValid('confirmer-suppression', (string) $request->request->get('_token'))) {
            $this->addFlash('erreur', 'La vérification de sécurité a échoué. Clique sur le bouton pour réessayer.');

            return $this->render('parametres/rgpd/confirmer_suppression.html.twig', [
                'utilisateur' => $utilisateur,
                'automatique' => false,
            ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        $connecteSurCeCompte = $this->getUser() instanceof Utilisateur && $this->getUser()->getId() === $utilisateur->getId();
        if ($connecteSurCeCompte) {
            $security->logout(false);
        }
        $gestionCompte->supprimer($utilisateur, MotifSuppression::Demande);
        $this->addFlash('au_revoir', true);

        return $this->redirectToRoute('app_home', status: Response::HTTP_SEE_OTHER);
    }

    private function lienInvalide(): Response
    {
        $this->addFlash('erreur', 'Ce lien a expiré ou n\'est plus valable. Refais la demande depuis tes paramètres si tu veux toujours supprimer ton compte.');

        return $this->redirectToRoute('app_home', status: Response::HTTP_SEE_OTHER);
    }
}
