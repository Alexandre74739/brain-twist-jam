<?php

namespace App\Controller;

use App\Entity\DemandeEquipe;
use App\Equipe\ActionEquipeImpossible;
use App\Equipe\GestionEquipe;
use App\Security\EquipeVoter;
use App\Security\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(Role::PARTICIPANT)]
final class DemandeEquipeController extends AbstractController
{
    public function __construct(
        private readonly GestionEquipe $gestionEquipe,
    ) {}

    #[Route('/equipes/demandes/{id}/annuler', name: 'app_equipe_demande_annuler', methods: ['POST'])]
    #[IsGranted(EquipeVoter::DEMANDEUR, subject: 'demande')]
    #[IsCsrfTokenValid('annuler-demande', tokenKey: '_token')]
    public function annuler(DemandeEquipe $demande, Request $request): Response
    {
        $equipe = $demande->getEquipe();
        $this->gestionEquipe->retirerDemande($demande);
        $this->addFlash('succes', \sprintf('Ta demande à l\'équipe %s est annulée.', $equipe->getNom()));

        if ('fiche' === $request->request->get('depuis')) {
            return $this->redirect($this->generateUrl('app_equipe_fiche', ['slug' => $equipe->getSlug()]).'#rejoindre', Response::HTTP_SEE_OTHER);
        }

        return $this->redirect($this->generateUrl('app_profil_equipe').'#demandes-envoyees', Response::HTTP_SEE_OTHER);
    }

    #[Route('/profil/equipe/demandes/{id}/accepter', name: 'app_equipe_demande_accepter', methods: ['POST'])]
    #[IsGranted(EquipeVoter::MEMBRE, subject: 'demande')]
    #[IsCsrfTokenValid('repondre-demande', tokenKey: '_token')]
    public function accepter(DemandeEquipe $demande): Response
    {
        try {
            $nouveau = $this->gestionEquipe->accepterDemande($demande);
            $this->addFlash('succes', \sprintf('%s fait maintenant partie de l\'équipe.', $nouveau->getPseudo()));
        } catch (ActionEquipeImpossible $erreur) {
            $this->addFlash('erreur', $erreur->getMessage());
        }

        return $this->retourEquipe();
    }

    #[Route('/profil/equipe/demandes/{id}/refuser', name: 'app_equipe_demande_refuser', methods: ['POST'])]
    #[IsGranted(EquipeVoter::MEMBRE, subject: 'demande')]
    #[IsCsrfTokenValid('repondre-demande', tokenKey: '_token')]
    public function refuser(DemandeEquipe $demande): Response
    {
        $pseudo = $demande->getDemandeur()->getPseudo();
        $this->gestionEquipe->retirerDemande($demande);
        $this->addFlash('succes', \sprintf('La demande de %s est refusée.', $pseudo));

        return $this->retourEquipe();
    }

    private function retourEquipe(): Response
    {
        return $this->redirect($this->generateUrl('app_profil_equipe').'#inviter', Response::HTTP_SEE_OTHER);
    }
}
