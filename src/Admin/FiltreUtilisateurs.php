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

    public const array PROFILS = ['participant', 'admin', 'jury', 'partenaire'];

    public function __construct(
        #[Assert\Length(max: 180)]
        public ?string $recherche = null,
        public array|string|null $statut = null,
        #[Assert\Positive]
        public int $page = 1,
    ) {}

    public function texte(): string
    {
        return trim((string) $this->recherche);
    }

    public function statutsChoisis(): array
    {
        $choisis = array_map('strval', array_filter((array) $this->statut, 'is_scalar'));

        return array_values(array_filter(array_keys(self::STATUTS), static fn (string $statut) => \in_array($statut, $choisis, true)));
    }

    public function estChoisi(string $statut): bool
    {
        return \in_array($statut, $this->statutsChoisis(), true);
    }

    public function profilsChoisis(): array
    {
        return array_values(array_intersect($this->statutsChoisis(), self::PROFILS));
    }

    public static function role(string $profil): ?Role
    {
        return match ($profil) {
            'admin' => Role::Admin,
            'jury' => Role::Jury,
            'partenaire' => Role::Partenaire,
            default => null,
        };
    }

    public function estActif(): bool
    {
        return '' !== $this->texte() || [] !== $this->statutsChoisis();
    }

    public function parametres(int $page): array
    {
        return array_filter([
            'recherche' => $this->texte(),
            'statut' => $this->statutsChoisis(),
            'page' => $page > 1 ? $page : null,
        ], static fn ($valeur) => null !== $valeur && '' !== $valeur && [] !== $valeur);
    }
}
