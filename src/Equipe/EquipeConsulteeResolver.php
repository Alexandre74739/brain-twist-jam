<?php

namespace App\Equipe;

use App\Entity\Utilisateur;
use App\Repository\EquipeRepository;
use App\Security\EquipeVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsTargetedValueResolver;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[AsTargetedValueResolver]
final readonly class EquipeConsulteeResolver implements ValueResolverInterface
{
    public const string PARAMETRE = 'equipe';

    public function __construct(
        private EquipeRepository $equipes,
        private Security $security,
    ) {}

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $slug = $request->query->getString(self::PARAMETRE);

        if ('' === $slug) {
            $utilisateur = $this->security->getUser();
            $equipe = $utilisateur instanceof Utilisateur ? $utilisateur->getEquipe() : null;

            if (null === $equipe && !$argument->isNullable()) {
                throw new NotFoundHttpException('Tu ne fais partie d\'aucune équipe.');
            }

            return [$equipe];
        }

        $equipe = $this->equipes->trouverParSlugAvecMembres($slug) ?? throw new NotFoundHttpException('Cette équipe n\'existe pas ou plus.');

        if (!$this->security->isGranted(EquipeVoter::MEMBRE, $equipe)) {
            throw new AccessDeniedHttpException('Tu ne fais pas partie de cette équipe.');
        }

        return [$equipe];
    }
}
