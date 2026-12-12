<?php

namespace App\Entity;

use App\Equipe\AppartientAEquipe;
use App\Repository\UtilisateurRepository;
use App\Security\Role;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[UniqueEntity(fields: ['pseudo'], message: 'Ce pseudo est déjà pris.')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface, AppartientAEquipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'Indique ton adresse e-mail.')]
    #[Assert\Email(message: 'Cette adresse e-mail n\'est pas valide.')]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column(nullable: true)]
    private ?string $password = null;

    #[ORM\Column(name: 'mot_de_passe_a_changer', options: ['default' => false])]
    private bool $motDePasseAChanger = false;

    #[ORM\Column(length: 64, unique: true, nullable: true)]
    private ?string $googleId = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $avatarUrl = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $photoModifieeLe = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indique ton prénom.')]
    #[Assert\Length(max: 100)]
    #[Assert\Regex(pattern: '/^[\p{L}\p{M}][\p{L}\p{M} \'’.-]*\z/u', message: 'Ton prénom ne peut contenir que des lettres, des espaces, des apostrophes, des points et des tirets.')]
    private ?string $prenom = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indique ton nom.')]
    #[Assert\Length(max: 100)]
    #[Assert\Regex(pattern: '/^[\p{L}\p{M}][\p{L}\p{M} \'’.-]*\z/u', message: 'Ton nom ne peut contenir que des lettres, des espaces, des apostrophes, des points et des tirets.')]
    private ?string $nom = null;

    #[ORM\Column(length: 30, unique: true)]
    #[Assert\NotBlank(message: 'Choisis un pseudo.')]
    #[Assert\Length(min: 3, max: 30, minMessage: 'Ton pseudo doit faire au moins {{ limit }} caractères.', maxMessage: 'Ton pseudo doit faire au plus {{ limit }} caractères.')]
    #[Assert\Regex(pattern: '/^[\p{L}\p{N}_.-]+\z/u', message: 'Ton pseudo peut contenir des lettres, des chiffres, des points, des tirets et des tirets bas.')]
    private ?string $pseudo = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'Indique ta date de naissance.')]
    #[Assert\LessThanOrEqual('-15 years', message: 'Tu dois avoir au moins 15 ans pour t\'inscrire.')]
    #[Assert\GreaterThan('1900-01-01', message: 'Cette date de naissance n\'est pas valide.')]
    private ?\DateTimeImmutable $dateNaissance = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indique ta ville.')]
    #[Assert\Length(max: 100)]
    #[Assert\Regex(pattern: '/^[\p{L}\p{M}][\p{L}\p{M}\p{N} \'’.-]*\z/u', message: 'Ta ville ne peut contenir que des lettres, des chiffres, des espaces, des apostrophes, des points et des tirets.')]
    private ?string $ville = null;

    #[ORM\Column]
    private bool $estVerifie = false;

    #[ORM\Column]
    private \DateTimeImmutable $creeLe;

    #[ORM\Column]
    private \DateTimeImmutable $derniereActiviteLe;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $avertiInactiviteLe = null;

    #[ORM\ManyToOne(inversedBy: 'membres')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Equipe $equipe = null;

    public function __construct()
    {
        $this->creeLe = new \DateTimeImmutable();
        $this->derniereActiviteLe = $this->creeLe;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = null === $email ? null : mb_strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';
        if ($this->estParticipant()) {
            $roles[] = Role::PARTICIPANT;
        }

        return array_values(array_unique($roles));
    }

    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function estParticipant(): bool
    {
        return [] === array_filter($this->roles, static fn (string $role) => null !== Role::tryFrom($role));
    }

    public function aLeRole(Role $role): bool
    {
        return \in_array($role->value, $this->roles, true);
    }

    public function ajouterRole(Role $role): static
    {
        if (!$this->aLeRole($role)) {
            $this->roles[] = $role->value;
        }

        return $this;
    }

    public function retirerRole(Role $role): static
    {
        $this->roles = array_values(array_diff($this->roles, [$role->value]));

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function doitChangerMotDePasse(): bool
    {
        return $this->motDePasseAChanger;
    }

    public function imposerChangementMotDePasse(): static
    {
        $this->motDePasseAChanger = true;

        return $this;
    }

    public function confirmerChangementMotDePasse(): static
    {
        $this->motDePasseAChanger = false;

        return $this;
    }

    public function getGoogleId(): ?string
    {
        return $this->googleId;
    }

    public function getAvatarUrl(): ?string
    {
        return $this->avatarUrl;
    }

    public function lierGoogle(string $googleId, ?string $avatarUrl): static
    {
        $this->googleId = $googleId;
        $this->avatarUrl = $avatarUrl;

        return $this;
    }

    public function getPhotoModifieeLe(): ?\DateTimeImmutable
    {
        return $this->photoModifieeLe;
    }

    public function aUnePhoto(): bool
    {
        return null !== $this->photoModifieeLe;
    }

    public function marquerPhotoModifiee(): static
    {
        $this->photoModifieeLe = new \DateTimeImmutable();

        return $this;
    }

    public function oublierPhoto(): static
    {
        $this->photoModifieeLe = null;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(?string $prenom): static
    {
        $this->prenom = null === $prenom ? null : trim($prenom);

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = null === $nom ? null : trim($nom);

        return $this;
    }

    public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    public function setPseudo(?string $pseudo): static
    {
        $this->pseudo = null === $pseudo ? null : trim($pseudo);

        return $this;
    }

    public function getInitiales(): string
    {
        return mb_strtoupper(mb_substr((string) $this->prenom, 0, 1) . mb_substr((string) $this->nom, 0, 1));
    }

    public function getDateNaissance(): ?\DateTimeImmutable
    {
        return $this->dateNaissance;
    }

    public function setDateNaissance(?\DateTimeImmutable $dateNaissance): static
    {
        $this->dateNaissance = $dateNaissance;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): static
    {
        $this->ville = null === $ville ? null : trim($ville);

        return $this;
    }

    public function estVerifie(): bool
    {
        return $this->estVerifie;
    }

    public function marquerVerifie(): static
    {
        $this->estVerifie = true;

        return $this;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    public function getDerniereActiviteLe(): \DateTimeImmutable
    {
        return $this->derniereActiviteLe;
    }

    public function marquerActif(): static
    {
        $this->derniereActiviteLe = new \DateTimeImmutable();
        $this->avertiInactiviteLe = null;

        return $this;
    }

    public function getAvertiInactiviteLe(): ?\DateTimeImmutable
    {
        return $this->avertiInactiviteLe;
    }

    public function getEquipe(): ?Equipe
    {
        return $this->equipe;
    }

    public function rejoindre(Equipe $equipe): static
    {
        $this->equipe = $equipe;
        $equipe->ajouterMembre($this);

        return $this;
    }

    public function quitterEquipe(): static
    {
        $this->equipe?->retirerMembre($this);
        $this->equipe = null;

        return $this;
    }

    public function __serialize(): array
    {
        $donnees = (array) $this;
        $donnees["\0" . self::class . "\0password"] = hash('crc32c', (string) $this->password);
        unset($donnees["\0" . self::class . "\0equipe"]);

        return $donnees;
    }
}
