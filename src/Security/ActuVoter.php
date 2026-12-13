<?php

namespace App\Security;

use App\Entity\Actu;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class ActuVoter extends Voter
{
    public const string MODIFIER = 'ACTU_MODIFIER';

    public function __construct(
        private readonly AccessDecisionManagerInterface $decisions,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::MODIFIER === $attribute && $subject instanceof Actu;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $utilisateur = $token->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return false;
        }

        if ($this->decisions->decide($token, [Role::Admin->value])) {
            return true;
        }

        return !$subject->isValide() && $subject->estDe($utilisateur) && $this->decisions->decide($token, [Role::Jury->value]);
    }
}
