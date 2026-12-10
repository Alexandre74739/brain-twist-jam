<?php

namespace App\Equipe;

use App\Entity\DocumentEquipe;
use App\Entity\Equipe;
use App\Entity\MorceauDocument;
use App\Entity\Utilisateur;
use App\Repository\DocumentEquipeRepository;
use App\Repository\MorceauDocumentRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DocumentsEquipe
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private DocumentEquipeRepository $documents,
        private MorceauDocumentRepository $morceaux,
        private ActualisationEquipe $actualisation,
    ) {}

    public function preparer(Equipe $equipe, Utilisateur $auteur, PreparationDocument $preparation): DocumentEquipe
    {
        $nomFichier = $this->nettoyerNom($preparation->nomFichier);
        $extension = pathinfo($nomFichier, \PATHINFO_EXTENSION);

        if (!FormatsDocument::estAccepte($extension)) {
            throw new ActionEquipeImpossible(\sprintf('« %s » : ce type de fichier n\'est pas accepté.', $nomFichier));
        }
        if (null === $preparation->compression && $preparation->tailleStockee !== $preparation->tailleOriginale) {
            throw new ActionEquipeImpossible(\sprintf('« %s » : la taille annoncée ne correspond pas.', $nomFichier));
        }

        $this->documents->supprimerInachevesAvant($equipe, new \DateTimeImmutable('-1 day'));

        $document = new DocumentEquipe(
            $equipe,
            $preparation->categorie,
            $nomFichier,
            FormatsDocument::typeMime($extension),
            $preparation->tailleOriginale,
            $preparation->tailleStockee,
            $preparation->compression,
            (int) ceil($preparation->tailleStockee / FormatsDocument::TAILLE_MORCEAU),
            $auteur,
        );

        $this->entityManager->persist($document);
        $this->entityManager->flush();

        return $document;
    }

    public function recevoir(DocumentEquipe $document, int $position, string $contenu): void
    {
        if ($document->estComplet()) {
            throw new ActionEquipeImpossible('Ce document est déjà complet.');
        }
        if ($position < 0 || $position >= $document->getNombreMorceaux()) {
            throw new ActionEquipeImpossible('Ce morceau n\'appartient pas au document.');
        }
        if (\strlen($contenu) !== $this->tailleAttendue($document, $position)) {
            throw new ActionEquipeImpossible('Ce morceau est incomplet. Réessaie.');
        }

        $this->morceaux->supprimer($document, $position);
        $morceau = new MorceauDocument($document, $position, $contenu);
        $this->entityManager->persist($morceau);
        $this->entityManager->flush();
        $this->entityManager->detach($morceau);
    }

    public function finaliser(DocumentEquipe $document): void
    {
        $bilan = $this->morceaux->bilan($document);

        if ($bilan['nombre'] !== $document->getNombreMorceaux() || $bilan['taille'] !== $document->getTailleStockee()) {
            throw new ActionEquipeImpossible(\sprintf('« %s » n\'a pas été reçu en entier. Réessaie.', $document->getNomFichier()));
        }

        $document->marquerComplet();
        $this->entityManager->flush();
        $this->actualisation->signaler($document->getEquipe(), ZoneEquipe::Documents);
    }

    public function supprimer(DocumentEquipe $document): void
    {
        $equipe = $document->getEquipe();
        $this->entityManager->remove($document);
        $this->entityManager->flush();
        $this->actualisation->signaler($equipe, ZoneEquipe::Documents);
    }

    private function tailleAttendue(DocumentEquipe $document, int $position): int
    {
        $dernier = $document->getNombreMorceaux() - 1;

        return $position < $dernier
            ? FormatsDocument::TAILLE_MORCEAU
            : $document->getTailleStockee() - FormatsDocument::TAILLE_MORCEAU * $dernier;
    }

    private function nettoyerNom(string $nom): string
    {
        $nom = preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', basename(str_replace('\\', '/', $nom))) ?? '';

        return mb_substr(trim($nom), -255) ?: 'document';
    }
}
