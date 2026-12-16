<?php

namespace App\Repository;

use App\Entity\Equipe;
use App\Entity\ReactionEquipe;
use App\Entity\Utilisateur;
use App\Jeu\Reaction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use Doctrine\Persistence\ManagerRegistry;

class ReactionEquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReactionEquipe::class);
    }

    public function resumer(Equipe $equipe, Utilisateur $utilisateur): array
    {
        return $this->resumerPour([$equipe], $utilisateur)[$equipe->getId()];
    }

    public function resumerPour(array $equipes, Utilisateur $utilisateur): array
    {
        $ids = array_map(static fn (Equipe $equipe) => $equipe->getId(), $equipes);
        if ([] === $ids) {
            return [];
        }

        $lignes = $this->getEntityManager()->getConnection()->fetchAllAssociative(
            'SELECT equipe_id, reaction, COUNT(*) AS nombre, BOOL_OR(utilisateur_id = ?) AS mienne FROM reaction_equipe WHERE equipe_id IN (?) GROUP BY equipe_id, reaction',
            [$utilisateur->getId(), $ids],
            [ParameterType::INTEGER, ArrayParameterType::INTEGER],
        );

        $parEquipe = array_fill_keys($ids, []);
        foreach ($lignes as $ligne) {
            $parEquipe[$ligne['equipe_id']][$ligne['reaction']] = $ligne;
        }

        return array_map($this->construire(...), $parEquipe);
    }

    public function choisir(Equipe $equipe, Utilisateur $utilisateur, Reaction $reaction): void
    {
        $connexion = $this->getEntityManager()->getConnection();
        $parametres = [$equipe->getId(), $utilisateur->getId(), $reaction->value];

        $retirees = $connexion->executeStatement('DELETE FROM reaction_equipe WHERE equipe_id = ? AND utilisateur_id = ? AND reaction = ?', $parametres);
        if (0 === $retirees) {
            $connexion->executeStatement(
                'INSERT INTO reaction_equipe (equipe_id, utilisateur_id, reaction, ajoutee_le) VALUES (?, ?, ?, NOW())
                ON CONFLICT (equipe_id, utilisateur_id) DO UPDATE SET reaction = EXCLUDED.reaction, ajoutee_le = EXCLUDED.ajoutee_le',
                $parametres,
            );
        }
    }

    private function construire(array $lignes): array
    {
        $resume = array_map(static fn (Reaction $reaction) => [
            'reaction' => $reaction,
            'nombre' => (int) ($lignes[$reaction->value]['nombre'] ?? 0),
            'mienne' => (bool) ($lignes[$reaction->value]['mienne'] ?? false),
        ], Reaction::cases());
        usort($resume, static fn (array $a, array $b) => $b['nombre'] <=> $a['nombre']);

        return $resume;
    }
}
