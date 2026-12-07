<?php

namespace App\Entity;

use App\Repository\DemandeReinitialisationRepository;
use Doctrine\ORM\Mapping as ORM;
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordRequestInterface;
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordRequestTrait;

#[ORM\Entity(repositoryClass: DemandeReinitialisationRepository::class)]
class DemandeReinitialisation implements ResetPasswordRequestInterface
{
    use ResetPasswordRequestTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $user;

    public function __construct(Utilisateur $utilisateur, \DateTimeInterface $expiresAt, string $selector, string $hashedToken)
    {
        $this->user = $utilisateur;
        $this->initialize($expiresAt, $selector, $hashedToken);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): Utilisateur
    {
        return $this->user;
    }
}
