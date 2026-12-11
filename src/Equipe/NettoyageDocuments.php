<?php

namespace App\Equipe;

use App\Repository\DocumentEquipeRepository;

final readonly class NettoyageDocuments
{
    public const string PREFIXE = 'equipes/';
    public const string DELAI_ORPHELINS = '1 day';

    public function __construct(
        private DocumentsEquipe $documents,
        private DocumentEquipeRepository $depot,
        private StockageDocuments $stockage,
    ) {}

    /**
     * @return array{inacheves: int, orphelins: int}
     */
    public function nettoyer(): array
    {
        $inacheves = $this->documents->oublier($this->depot->inachevesAvant(new \DateTimeImmutable('-'.DocumentsEquipe::DUREE_RESERVATION)));

        $orphelins = 0;
        if ($this->stockage->estActif()) {
            $connues = $this->depot->cles();
            $limite = new \DateTimeImmutable('-'.self::DELAI_ORPHELINS);

            foreach ($this->stockage->lister(self::PREFIXE) as $cle => $modifieLe) {
                if (!isset($connues[$cle]) && $modifieLe < $limite && $this->documents->supprimerFichier($cle)) {
                    ++$orphelins;
                }
            }
        }

        return ['inacheves' => $inacheves, 'orphelins' => $orphelins];
    }
}
