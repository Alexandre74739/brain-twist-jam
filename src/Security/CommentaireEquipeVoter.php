<?php

namespace App\Security;

use App\Entity\CommentaireEquipe;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class CommentaireEquipeVoter extends Voter
{
    public const string MODIFIER = 'COMMENTAIRE_MODIFIER';
    public const string SUPPRIMER = 'COMMENTAIRE_SUPPRIMER';

    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::MODIFIER, self::SUPPRIMER], true) && $subject instanceof CommentaireEquipe;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $utilisateur = $token->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return false;
        }

        $estAuteur = $subject->getAuteur()?->getId() === $utilisateur->getId();

        return self::MODIFIER === $attribute
            ? $estAuteur
            : $estAuteur || $this->accessDecisionManager->decide($token, [Role::Admin->value]);
    }
}
