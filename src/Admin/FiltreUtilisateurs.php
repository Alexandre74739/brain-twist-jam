<?php

namespace App\Admin;

use App\Security\Role;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class FiltreUtilisateurs
{
    public const array STATUTS = [
        'non-confirmes' => 'Non confirmés',
        'sans-equipe' => 'Sans équipe',
        'participant' => 'Participants',
        'admin' => 'Admins',
        'jury' => 'Jury',
        'partenaire' => 'Partenaires',
    ];

    public function __construct(
        #[Assert\Length(max: 180)]
        public ?string $recherche = null,
        public ?string $statut = null,
        #[Assert\Positive]
        public int $page = 1,
    ) {}

    public function texte(): string
    {
        return trim((string) $this->recherche);
    }

    public function statutChoisi(): ?string
    {
        return \array_key_exists((string) $this->statut, self::STATUTS) ? $this->statut : null;
    }

    public function roleChoisi(): ?Role
    {
        return match ($this->statutChoisi()) {
            'admin' => Role::Admin,
            'jury' => Role::Jury,
            'partenaire' => Role::Partenaire,
            default => null,
        };
    }

    public function estActif(): bool
    {
        return '' !== $this->texte() || null !== $this->statutChoisi();
    }

    public function parametres(int $page): array
    {
        return array_filter([
            'recherche' => $this->texte(),
            'statut' => $this->statutChoisi(),
            'page' => $page > 1 ? $page : null,
        ], static fn ($valeur) => null !== $valeur && '' !== $valeur);
    }
}
