<?php

namespace App\Controller;

use App\Entity\Equipe;
use App\Entity\InvitationEquipe;
use App\Entity\Utilisateur;
use App\Equipe\ActionEquipeImpossible;
use App\Equipe\EquipeConsultee;
use App\Equipe\GestionEquipe;
use App\Equipe\LiensEquipe;
use App\Security\EquipeVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(EquipeVoter::ESPACE)]
#[Route('/profil/equipe/invitations')]
final class InvitationEquipeController extends AbstractController
{
    public function __construct(
        private readonly GestionEquipe $gestionEquipe,
        private readonly LiensEquipe $liens,
    ) {}

    #[Route('/inviter/{id}', name: 'app_equipe_inviter', methods: ['POST'])]
    #[IsCsrfTokenValid('inviter-membre', tokenKey: '_token')]
    public function inviter(Utilisateur $invite, #[CurrentUser] Utilisateur $utilisateur, #[EquipeConsultee] Equipe $equipe, RateLimiterFactoryInterface $invitationEquipeLimiter): Response
    {

        if (!$invitationEquipeLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            $this->addFlash('erreur', 'Tu as envoyé beaucoup d\'invitations. Patiente un peu avant d\'en envoyer d\'autres.');

            return $this->retour($equipe, 'inviter');
        }

        try {
            $this->gestionEquipe->inviter($equipe, $utilisateur, $invite);
            $this->addFlash('succes', \sprintf('Invitation envoyée à %s.', $invite->getPseudo()));
        } catch (ActionEquipeImpossible $erreur) {
            $this->addFlash('erreur', $erreur->getMessage());
        }

        return $this->retour($equipe, 'inviter');
    }

    #[Route('/{id}/annuler', name: 'app_equipe_invitation_annuler', methods: ['POST'])]
    #[IsGranted(EquipeVoter::MEMBRE, subject: 'invitation')]
    #[IsCsrfTokenValid('annuler-invitation', tokenKey: '_token')]
    public function annuler(InvitationEquipe $invitation): Response
    {
        $pseudo = $invitation->getInvite()->getPseudo();
        $this->gestionEquipe->annuler($invitation);
        $this->addFlash('succes', \sprintf('L\'invitation de %s est annulée.', $pseudo));

        return $this->retour($invitation->getEquipe(), 'inviter');
    }

    #[Route('/{id}/accepter', name: 'app_equipe_invitation_accepter', methods: ['POST'])]
    #[IsGranted(EquipeVoter::DESTINATAIRE, subject: 'invitation')]
    #[IsCsrfTokenValid('repondre-invitation', tokenKey: '_token')]
    public function accepter(InvitationEquipe $invitation): Response
    {
        try {
            $equipe = $this->gestionEquipe->accepter($invitation);
            $this->addFlash('succes', \sprintf('Bienvenue dans l\'équipe %s !', $equipe->getNom()));
        } catch (ActionEquipeImpossible $erreur) {
            $this->addFlash('erreur', $erreur->getMessage());
        }

        return $this->retourProfil();
    }

    #[Route('/{id}/refuser', name: 'app_equipe_invitation_refuser', methods: ['POST'])]
    #[IsGranted(EquipeVoter::DESTINATAIRE, subject: 'invitation')]
    #[IsCsrfTokenValid('repondre-invitation', tokenKey: '_token')]
    public function refuser(InvitationEquipe $invitation): Response
    {
        $nomEquipe = $invitation->getEquipe()->getNom();
        $this->gestionEquipe->annuler($invitation);
        $this->addFlash('succes', \sprintf('Tu as refusé l\'invitation de l\'équipe %s.', $nomEquipe));

        return $this->retourProfil();
    }

    private function retour(Equipe $equipe, string $ancre): Response
    {
        return $this->redirect($this->liens->page($equipe, $ancre), Response::HTTP_SEE_OTHER);
    }

    private function retourProfil(): Response
    {
        return $this->redirectToRoute('app_profil_equipe', status: Response::HTTP_SEE_OTHER);
    }
}
