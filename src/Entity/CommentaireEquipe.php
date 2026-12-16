<?php

namespace App\Entity;

use App\Repository\CommentaireEquipeRepository;
use App\Security\Role;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommentaireEquipeRepository::class)]
#[ORM\Index(columns: ['equipe_id', 'ecrit_le'])]
#[ORM\UniqueConstraint(name: 'commentaire_equipe_un_par_auteur', columns: ['equipe_id', 'auteur_id'], options: ['where' => '(parent_id IS NULL)'])]
class CommentaireEquipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Equipe $equipe;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $auteur;

    #[ORM\ManyToOne(inversedBy: 'reponses')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?CommentaireEquipe $parent = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $reponseA = null;

    #[ORM\OneToMany(targetEntity: CommentaireEquipe::class, mappedBy: 'parent')]
    #[ORM\OrderBy(['ecritLe' => 'ASC', 'id' => 'ASC'])]
    private Collection $reponses;

    #[ORM\Column(type: Types::TEXT)]
    private string $contenu;

    #[ORM\Column]
    private \DateTimeImmutable $ecritLe;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $modifieLe = null;

    public function __construct(Equipe $equipe, Utilisateur $auteur, string $contenu, ?self $repondA = null)
    {
        $this->equipe = $equipe;
        $this->auteur = $auteur;
        $this->contenu = trim($contenu);
        $this->ecritLe = new \DateTimeImmutable();
        $this->reponses = new ArrayCollection();

        if (null !== $repondA) {
            $this->parent = $repondA->getParent() ?? $repondA;
            $this->reponseA = $repondA->getParent() !== null && $repondA->getAuteur()?->getId() !== $auteur->getId() ? $repondA->getAuteur() : null;
            $this->parent->reponses->add($this);
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEquipe(): Equipe
    {
        return $this->equipe;
    }

    public function getAuteur(): ?Utilisateur
    {
        return $this->auteur;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function getReponseA(): ?Utilisateur
    {
        return $this->reponseA;
    }

    public function getReponses(): Collection
    {
        return $this->reponses;
    }

    public function getContenu(): string
    {
        return $this->contenu;
    }

    public function getEcritLe(): \DateTimeImmutable
    {
        return $this->ecritLe;
    }

    public function getModifieLe(): ?\DateTimeImmutable
    {
        return $this->modifieLe;
    }

    public function modifier(string $contenu): void
    {
        $contenu = trim($contenu);
        if ($contenu === $this->contenu) {
            return;
        }

        $this->contenu = $contenu;
        $this->modifieLe = new \DateTimeImmutable();
    }

    public function estDeLOrganisation(): bool
    {
        return null !== $this->auteur && ($this->auteur->aLeRole(Role::Admin) || $this->auteur->aLeRole(Role::Jury));
    }
}
