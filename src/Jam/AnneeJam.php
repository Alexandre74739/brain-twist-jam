<?php

namespace App\Jam;

use App\Entity\Edition;
use App\Entity\Participation;
use App\Security\Role;

final readonly class AnneeJam
{
    public function __construct(
        public Edition $edition,
        public ?Participation $participation,
        public array $roles,
    ) {}

    public function getAnnee(): int
    {
        return $this->edition->getAnnee();
    }

    public function estOrganisation(): bool
    {
        return null === $this->participation;
    }

    public function rolesLisibles(): string
    {
        $libelles = array_map(static fn (Role $role) => mb_strtolower($role->libelle()), $this->roles);
        $dernier = array_pop($libelles);

        return [] === $libelles ? (string) $dernier : implode(', ', $libelles).' et '.$dernier;
    }

    public function enTantQue(): string
    {
        $roles = $this->rolesLisibles();

        return (preg_match('/^[aeiouyh]/u', $roles) ? 'en tant qu\'' : 'en tant que ').$roles;
    }
}
