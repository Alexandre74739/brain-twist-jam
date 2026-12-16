<?php

namespace App\Entity;

use App\Equipe\Specialite;
use App\Equipe\TypeImage;
use App\Jeu\JeuItch;
use App\Repository\EquipeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EquipeRepository::class)]
#[UniqueEntity(fields: ['nom'], message: 'Ce nom d\'équipe est déjà pris.')]
#[UniqueEntity(fields: ['slug'], message: 'Ce nom d\'équipe est déjà pris.', errorPath: 'nom')]
class Equipe
{
    public const int TAILLE_MAX = 4;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40, unique: true)]
    #[Assert\NotBlank(message: 'Donne un nom à ton équipe.')]
    #[Assert\Length(min: 3, max: 40, minMessage: 'Le nom doit faire au moins {{ limit }} caractères.', maxMessage: 'Le nom doit faire au plus {{ limit }} caractères.')]
    #[Assert\Regex(pattern: '/^[\p{L}\p{M}\p{N}][\p{L}\p{M}\p{N} \'’!?&.,_-]*\z/u', message: 'Le nom peut contenir des lettres, des chiffres, des espaces et un peu de ponctuation.')]
    private ?string $nom = null;

    #[ORM\Column(length: 80, unique: true)]
    private ?string $slug = null;

    #[ORM\Column]
    private bool $recrute = false;

    #[ORM\Column(type: Types::JSON)]
    private array $specialitesRecherchees = [];

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    #[Assert\Url(message: 'Ce lien n\'est pas valide.', requireTld: true)]
    #[Assert\Regex(pattern: '#^https://[a-z0-9-]+\.itch\.io(/\S*)?\z#i', message: 'Indique un lien itch.io, par exemple https://ton-equipe.itch.io/ton-jeu.')]
    private ?string $lienItch = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $jeuItch = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $jeuActualiseLe = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $misEnAvantLe = null;

    #[ORM\Column]
    private \DateTimeImmutable $creeLe;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $banniereModifieeLe = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $logoModifieLe = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $chef = null;

    #[ORM\OneToMany(targetEntity: Utilisateur::class, mappedBy: 'equipe')]
    #[ORM\OrderBy(['pseudo' => 'ASC'])]
    private Collection $membres;

    public function __construct()
    {
        $this->creeLe = new \DateTimeImmutable();
        $this->membres = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = null === $nom ? null : trim($nom);
        $this->slug = null === $this->nom ? null : self::slugifier($this->nom);

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public static function slugifier(string $nom): string
    {
        return (new AsciiSlugger('fr'))->slug($nom)->lower()->toString();
    }

    public function isRecrute(): bool
    {
        return $this->recrute;
    }

    public function setRecrute(bool $recrute): static
    {
        $this->recrute = $recrute;

        return $this;
    }

    public function getSpecialitesRecherchees(): array
    {
        return array_values(array_filter(array_map(
            static fn (string $valeur) => Specialite::tryFrom($valeur),
            $this->specialitesRecherchees,
        )));
    }

    public function setSpecialitesRecherchees(array $specialites): static
    {
        $valeurs = array_map(static fn (Specialite $specialite) => $specialite->value, $specialites);
        $this->specialitesRecherchees = array_values(array_filter(
            array_map(static fn (Specialite $specialite) => $specialite->value, Specialite::cases()),
            static fn (string $valeur) => \in_array($valeur, $valeurs, true),
        ));

        return $this;
    }

    public function getLienItch(): ?string
    {
        return $this->lienItch;
    }

    public function setLienItch(?string $lienItch): static
    {
        $lienItch = null === $lienItch ? null : trim($lienItch);
        $lienItch = '' === $lienItch ? null : $lienItch;

        if ($lienItch !== $this->lienItch) {
            $this->jeuItch = null;
            $this->jeuActualiseLe = null;
        }

        $this->lienItch = $lienItch;

        return $this;
    }

    public function getJeu(): ?JeuItch
    {
        return null === $this->jeuItch ? null : JeuItch::depuisTableau($this->jeuItch);
    }

    public function getJeuActualiseLe(): ?\DateTimeImmutable
    {
        return $this->jeuActualiseLe;
    }

    public function jeuAActualiser(): bool
    {
        return null !== $this->lienItch && null === $this->jeuActualiseLe;
    }

    public function actualiserJeu(?JeuItch $jeu): static
    {
        $this->jeuItch = $jeu?->versTableau();
        $this->jeuActualiseLe = new \DateTimeImmutable();

        if (null === $jeu) {
            $this->misEnAvantLe = null;
        }

        return $this;
    }

    public function getMisEnAvantLe(): ?\DateTimeImmutable
    {
        return $this->misEnAvantLe;
    }

    public function isMisEnAvant(): bool
    {
        return null !== $this->misEnAvantLe;
    }

    public function mettreEnAvant(bool $misEnAvant): static
    {
        $this->misEnAvantLe = $misEnAvant ? ($this->misEnAvantLe ?? new \DateTimeImmutable()) : null;

        return $this;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    public function getBanniereModifieeLe(): ?\DateTimeImmutable
    {
        return $this->banniereModifieeLe;
    }

    public function getLogoModifieLe(): ?\DateTimeImmutable
    {
        return $this->logoModifieLe;
    }

    public function imageModifieeLe(TypeImage $type): ?\DateTimeImmutable
    {
        return match ($type) {
            TypeImage::Banniere => $this->banniereModifieeLe,
            TypeImage::Logo => $this->logoModifieLe,
        };
    }

    public function marquerImageModifiee(TypeImage $type): static
    {
        return $this->changerDateImage($type, new \DateTimeImmutable());
    }

    public function oublierImage(TypeImage $type): static
    {
        return $this->changerDateImage($type, null);
    }

    public function getMembres(): Collection
    {
        return $this->membres;
    }

    public function nombreMembres(): int
    {
        return $this->membres->count();
    }

    public function estComplete(): bool
    {
        return $this->membres->count() >= self::TAILLE_MAX;
    }

    public function placesRestantes(): int
    {
        return max(0, self::TAILLE_MAX - $this->membres->count());
    }

    public function getInitiales(): string
    {
        $mots = preg_split('/[\s_.-]+/u', (string) $this->nom, -1, \PREG_SPLIT_NO_EMPTY) ?: [''];

        return mb_strtoupper(mb_substr($mots[0], 0, 1).mb_substr($mots[1] ?? '', 0, 1));
    }

    public function ajouterMembre(Utilisateur $utilisateur): static
    {
        if (!$this->membres->contains($utilisateur)) {
            $this->membres->add($utilisateur);
        }

        return $this;
    }

    public function retirerMembre(Utilisateur $utilisateur): static
    {
        $this->membres->removeElement($utilisateur);

        if ($this->chef === $utilisateur) {
            $this->chef = null;
        }

        return $this;
    }

    public function getChef(): ?Utilisateur
    {
        return $this->chef;
    }

    public function estChef(Utilisateur $utilisateur): bool
    {
        if (null === $this->chef) {
            return false;
        }

        return $this->chef === $utilisateur
            || (null !== $utilisateur->getId() && $this->chef->getId() === $utilisateur->getId());
    }

    public function nommerChef(Utilisateur $utilisateur): static
    {
        if (!$this->membres->contains($utilisateur)) {
            throw new \InvalidArgumentException('Le chef doit faire partie de l\'équipe.');
        }

        $this->chef = $utilisateur;

        return $this;
    }

    public function successeurDe(Utilisateur $partant): ?Utilisateur
    {
        foreach ($this->membres as $membre) {
            if ($membre !== $partant) {
                return $membre;
            }
        }

        return null;
    }

    private function changerDateImage(TypeImage $type, ?\DateTimeImmutable $date): static
    {
        match ($type) {
            TypeImage::Banniere => $this->banniereModifieeLe = $date,
            TypeImage::Logo => $this->logoModifieLe = $date,
        };

        return $this;
    }
}
