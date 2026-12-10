<?php

namespace App\Entity;

use App\Equipe\AppartientAEquipe;
use App\Equipe\CategorieDocument;
use App\Repository\DocumentEquipeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DocumentEquipeRepository::class)]
#[ORM\Index(columns: ['equipe_id', 'categorie'])]
class DocumentEquipe implements AppartientAEquipe
{
    public const string COMPRESSION_GZIP = 'gzip';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Equipe $equipe;

    #[ORM\Column(length: 30, enumType: CategorieDocument::class)]
    private CategorieDocument $categorie;

    #[ORM\Column(length: 255)]
    private string $nomFichier;

    #[ORM\Column(length: 120)]
    private string $typeMime;

    #[ORM\Column]
    private int $tailleOriginale;

    #[ORM\Column]
    private int $tailleStockee;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $compression;

    #[ORM\Column]
    private int $nombreMorceaux;

    #[ORM\Column]
    private bool $complet = false;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $deposePar;

    #[ORM\Column]
    private \DateTimeImmutable $deposeLe;

    public function __construct(
        Equipe $equipe,
        CategorieDocument $categorie,
        string $nomFichier,
        string $typeMime,
        int $tailleOriginale,
        int $tailleStockee,
        ?string $compression,
        int $nombreMorceaux,
        Utilisateur $deposePar,
    ) {
        $this->equipe = $equipe;
        $this->categorie = $categorie;
        $this->nomFichier = $nomFichier;
        $this->typeMime = $typeMime;
        $this->tailleOriginale = $tailleOriginale;
        $this->tailleStockee = $tailleStockee;
        $this->compression = $compression;
        $this->nombreMorceaux = $nombreMorceaux;
        $this->deposePar = $deposePar;
        $this->deposeLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEquipe(): Equipe
    {
        return $this->equipe;
    }

    public function getCategorie(): CategorieDocument
    {
        return $this->categorie;
    }

    public function getNomFichier(): string
    {
        return $this->nomFichier;
    }

    public function getTitre(): string
    {
        return pathinfo($this->nomFichier, \PATHINFO_FILENAME) ?: $this->nomFichier;
    }

    public function getExtension(): string
    {
        return mb_strtoupper(pathinfo($this->nomFichier, \PATHINFO_EXTENSION));
    }

    public function getTypeMime(): string
    {
        return $this->typeMime;
    }

    public function getTailleOriginale(): int
    {
        return $this->tailleOriginale;
    }

    public function getTailleStockee(): int
    {
        return $this->tailleStockee;
    }

    public function getTailleLisible(): string
    {
        return self::formaterTaille($this->tailleOriginale);
    }

    public function getCompression(): ?string
    {
        return $this->compression;
    }

    public function getNombreMorceaux(): int
    {
        return $this->nombreMorceaux;
    }

    public function telechargeableDirectement(): bool
    {
        return 1 === $this->nombreMorceaux && null === $this->compression;
    }

    public function estComplet(): bool
    {
        return $this->complet;
    }

    public function marquerComplet(): static
    {
        $this->complet = true;

        return $this;
    }

    public function getDeposePar(): ?Utilisateur
    {
        return $this->deposePar;
    }

    public function getDeposeLe(): \DateTimeImmutable
    {
        return $this->deposeLe;
    }

    public static function formaterTaille(int $octets): string
    {
        if ($octets < 1024 * 1024) {
            return max(1, (int) round($octets / 1024)).' Ko';
        }

        return str_replace('.', ',', (string) round($octets / (1024 * 1024), 1)).' Mo';
    }
}
