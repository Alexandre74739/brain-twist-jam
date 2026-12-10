<?php

namespace App\Equipe;

use App\Entity\Equipe;
use App\Entity\MessageEquipe;
use App\Entity\Utilisateur;
use App\Repository\MessageEquipeRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DiscussionEquipe
{
    public const int HISTORIQUE = 50;

    public function __construct(
        private MessageEquipeRepository $messages,
        private EntityManagerInterface $entityManager,
        private PublicationDiscussion $publication,
    ) {}

    public function historique(Equipe $equipe): array
    {
        return $this->messages->derniers($equipe, self::HISTORIQUE);
    }

    public function canalDirect(Equipe $equipe): ?string
    {
        return $this->publication->estActive() ? PublicationDiscussion::canal($equipe) : null;
    }

    public function nouveaux(Equipe $equipe, int $dernierId): array
    {
        return $this->messages->apres($equipe, $dernierId, self::HISTORIQUE);
    }

    public function envoyer(Equipe $equipe, Utilisateur $auteur, string $contenu): MessageEquipe
    {
        $message = new MessageEquipe($equipe, $auteur, trim($contenu));

        $this->entityManager->persist($message);
        $this->entityManager->flush();
        $this->publication->publier($message);

        return $message;
    }
}
