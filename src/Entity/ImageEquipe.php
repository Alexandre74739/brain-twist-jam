<?php

namespace App\Entity;

use App\Equipe\TypeImage;
use App\Repository\ImageEquipeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ImageEquipeRepository::class)]
#[ORM\UniqueConstraint(columns: ['equipe_id', 'type'])]
class ImageEquipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Equipe $equipe;

    #[ORM\Column(length: 20, enumType: TypeImage::class)]
    private TypeImage $type;

    #[ORM\Column(type: Types::BLOB)]
    private mixed $contenu;

    #[ORM\Column(length: 30)]
    private string $typeMime;

    public function __construct(Equipe $equipe, TypeImage $type, string $contenu, string $typeMime)
    {
        $this->equipe = $equipe;
        $this->type = $type;
        $this->contenu = $contenu;
        $this->typeMime = $typeMime;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEquipe(): Equipe
    {
        return $this->equipe;
    }

    public function getType(): TypeImage
    {
        return $this->type;
    }

    public function getContenu(): string
    {
        if (\is_resource($this->contenu)) {
            rewind($this->contenu);

            return stream_get_contents($this->contenu);
        }

        return $this->contenu;
    }

    public function getTypeMime(): string
    {
        return $this->typeMime;
    }
}
