<?php

namespace App\Equipe;

use App\Entity\DocumentEquipe;
use App\Entity\Equipe;
use App\Entity\Utilisateur;
use App\Repository\DocumentEquipeRepository;
use AsyncAws\Core\Exception\Exception as ExceptionStockage;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

final readonly class DocumentsEquipe
{
    public const string DUREE_RESERVATION = '1 hour';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private DocumentEquipeRepository $documents,
        private StockageDocuments $stockage,
        private ActualisationEquipe $actualisation,
        private LoggerInterface $logger,
    ) {}

    public function preparer(Equipe $equipe, Utilisateur $auteur, PreparationDocument $preparation): DocumentEquipe
    {
        $nomFichier = $this->nettoyerNom($preparation->nomFichier);
        $extension = pathinfo($nomFichier, \PATHINFO_EXTENSION);

        if (!$this->stockage->estActif()) {
            throw new ActionEquipeImpossible('Le dépôt de documents est momentanément indisponible.');
        }
        if (!FormatsDocument::estAccepte($extension)) {
            throw new ActionEquipeImpossible(\sprintf('« %s » : ce type de fichier n\'est pas accepté.', $nomFichier));
        }
        if (null === $preparation->compression && $preparation->tailleStockee !== $preparation->tailleOriginale) {
            throw new ActionEquipeImpossible(\sprintf('« %s » : la taille annoncée ne correspond pas.', $nomFichier));
        }

        $this->oublier($this->documents->inachevesAvant($this->debutReservations(), $equipe));

        $restant = 0;
        $document = $this->entityManager->wrapInTransaction(function () use ($equipe, $auteur, $preparation, $nomFichier, $extension, &$restant): ?DocumentEquipe {
            $this->entityManager->lock($equipe, LockMode::PESSIMISTIC_WRITE);
            $restant = FormatsDocument::QUOTA_EQUIPE - $this->documents->espaceUtilise($equipe, $this->debutReservations());

            if ($preparation->tailleStockee > $restant) {
                return null;
            }

            $document = new DocumentEquipe(
                $equipe,
                $preparation->categorie,
                $nomFichier,
                FormatsDocument::typeMime($extension),
                $preparation->tailleOriginale,
                $preparation->tailleStockee,
                $preparation->compression,
                StockageDocuments::cle((int) $equipe->getId()),
                $auteur,
            );
            $this->entityManager->persist($document);
            $this->entityManager->flush();

            return $document;
        });

        if (null === $document) {
            throw new ActionEquipeImpossible(\sprintf(
                '« %s » ne rentre pas dans l\'espace de l\'équipe : il reste %s sur %s. Supprime des documents pour faire de la place.',
                $nomFichier,
                DocumentEquipe::formaterTaille(max(0, $restant)),
                DocumentEquipe::formaterTaille(FormatsDocument::QUOTA_EQUIPE),
            ));
        }

        return $document;
    }

    public function urlDepot(DocumentEquipe $document): string
    {
        return $this->stockage->urlDepot($document->getCle(), $document->getCompression());
    }

    public function finaliser(DocumentEquipe $document): void
    {
        if ($document->estComplet()) {
            return;
        }

        try {
            $taille = $this->stockage->taille($document->getCle());
        } catch (ExceptionStockage $erreur) {
            $this->logger->error('Stockage des documents injoignable : {erreur}', ['erreur' => $erreur->getMessage()]);

            throw new ActionEquipeImpossible('Le stockage ne répond pas. Réessaie dans un instant.');
        }

        if (null === $taille) {
            throw new ActionEquipeImpossible(\sprintf('« %s » n\'a pas été reçu. Réessaie.', $document->getNomFichier()));
        }
        if ($taille !== $document->getTailleStockee()) {
            $this->oublier([$document]);

            throw new ActionEquipeImpossible(\sprintf('« %s » n\'a pas été reçu en entier. Réessaie.', $document->getNomFichier()));
        }

        $document->marquerComplet();
        $this->entityManager->flush();
        $this->actualisation->signaler($document->getEquipe(), ZoneEquipe::Documents);
    }

    public function supprimer(DocumentEquipe $document): void
    {
        $equipe = $document->getEquipe();
        $this->oublier([$document]);
        $this->actualisation->signaler($equipe, ZoneEquipe::Documents);
    }

    public function espaceUtilise(Equipe $equipe): int
    {
        return $this->documents->espaceUtilise($equipe, $this->debutReservations());
    }

    /**
     * @param iterable<DocumentEquipe> $documents
     */
    public function oublier(iterable $documents): int
    {
        $cles = [];
        foreach ($documents as $document) {
            $cles[] = $document->getCle();
            $this->entityManager->remove($document);
        }
        if ([] === $cles) {
            return 0;
        }

        $this->entityManager->flush();
        foreach ($cles as $cle) {
            $this->supprimerFichier($cle);
        }

        return \count($cles);
    }

    public function supprimerFichier(string $cle): bool
    {
        try {
            $this->stockage->supprimer($cle);

            return true;
        } catch (ExceptionStockage $erreur) {
            $this->logger->warning('Suppression du fichier {cle} impossible : {erreur}', ['cle' => $cle, 'erreur' => $erreur->getMessage()]);

            return false;
        }
    }

    private function debutReservations(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('-'.self::DUREE_RESERVATION);
    }

    private function nettoyerNom(string $nom): string
    {
        $nom = preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', basename(str_replace('\\', '/', $nom))) ?? '';

        return mb_substr(trim($nom), -255) ?: 'document';
    }
}
