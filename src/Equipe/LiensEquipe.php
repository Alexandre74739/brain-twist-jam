<?php

namespace App\Equipe;

use App\Entity\Equipe;
use App\Entity\Utilisateur;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Attribute\AsTwigFunction;

final readonly class LiensEquipe
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private Security $security,
    ) {}

    #[AsTwigFunction('consultation_equipe')]
    public function estConsultation(Equipe $equipe): bool
    {
        $utilisateur = $this->security->getUser();

        return !$utilisateur instanceof Utilisateur || $utilisateur->getEquipe()?->getId() !== $equipe->getId();
    }

    #[AsTwigFunction('chemin_equipe')]
    public function chemin(Equipe $equipe, string $route, array $parametres = [], ?string $ancre = null): string
    {
        if ($this->estConsultation($equipe)) {
            $parametres[EquipeConsulteeResolver::PARAMETRE] = $equipe->getSlug();
        }

        return $this->urlGenerator->generate($route, $parametres).(null === $ancre ? '' : '#'.$ancre);
    }

    public function page(Equipe $equipe, ?string $ancre = null): string
    {
        return $this->chemin($equipe, 'app_profil_equipe', ancre: $ancre);
    }
}
