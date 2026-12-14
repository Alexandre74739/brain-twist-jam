<?php

namespace App\Command;

use App\Admin\AttributionRoles;
use App\Repository\UtilisateurRepository;
use App\Security\Role;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:role', description: 'Attribue ou retire un rôle (admin, jury, partenaire) à un compte')]
final readonly class RoleCommand
{
    public function __construct(
        private UtilisateurRepository $utilisateurs,
        private AttributionRoles $attribution,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'E-mail du compte')] string $email,
        #[Argument(description: 'Rôle : admin, jury ou partenaire')] string $role,
        #[Option(description: 'Retire le rôle au lieu de l\'attribuer')] bool $retirer = false,
    ): int {
        try {
            $roleVise = Role::depuisCode($role);
        } catch (\InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return 1;
        }

        $utilisateur = $this->utilisateurs->trouverParEmail($email);

        if (null === $utilisateur) {
            $io->error(\sprintf('Aucun compte avec l\'e-mail « %s ».', $email));

            return 1;
        }

        $roles = array_filter(
            Role::cases(),
            static fn (Role $role) => $role === $roleVise ? !$retirer : $utilisateur->aLeRole($role),
        );
        $equipeQuittee = $this->attribution->attribuer($utilisateur, $roles);

        $io->success(\sprintf(
            '%s : rôle %s %s.',
            $utilisateur->getPseudo(),
            $roleVise->libelle(),
            $retirer ? 'retiré' : 'attribué',
        ));

        if (null !== $equipeQuittee) {
            $io->note(\sprintf('%s a quitté l\'équipe %s.', $utilisateur->getPseudo(), $equipeQuittee));
        }

        return 0;
    }
}
