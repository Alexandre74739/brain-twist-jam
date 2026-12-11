<?php

namespace App\Security;

use App\Entity\DemandeEquipe;
use App\Entity\Equipe;
use App\Entity\InvitationEquipe;
use App\Entity\Utilisateur;
use App\Equipe\AppartientAEquipe;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class EquipeVoter extends Voter
{
    public const string MEMBRE = 'EQUIPE_MEMBRE';
    public const string CHEF = 'EQUIPE_CHEF';
    public const string DESTINATAIRE = 'INVITATION_DESTINATAIRE';
    public const string DEMANDEUR = 'DEMANDE_DEMANDEUR';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return match ($attribute) {
            self::MEMBRE, self::CHEF => $subject instanceof Equipe || $subject instanceof AppartientAEquipe,
            self::DESTINATAIRE => $subject instanceof InvitationEquipe,
            self::DEMANDEUR => $subject instanceof DemandeEquipe,
            default => false,
        };
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $utilisateur = $token->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return false;
        }

        if (self::DESTINATAIRE === $attribute) {
            return $subject->getInvite()->getId() === $utilisateur->getId();
        }
        if (self::DEMANDEUR === $attribute) {
            return $subject->getDemandeur()->getId() === $utilisateur->getId();
        }

        $equipe = $subject instanceof Equipe ? $subject : $subject->getEquipe();

        $membre = null !== $equipe
            && null !== $utilisateur->getEquipe()
            && $utilisateur->getEquipe()->getId() === $equipe->getId();

        return self::CHEF === $attribute
            ? $membre && $equipe->estChef($utilisateur)
            : $membre;
    }
}
