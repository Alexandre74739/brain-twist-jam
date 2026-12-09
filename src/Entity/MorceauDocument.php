<?php

namespace App\Entity;

use App\Repository\MorceauDocumentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MorceauDocumentRepository::class)]
#[ORM\UniqueConstraint(columns: ['document_id', 'position'])]
class MorceauDocument
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private DocumentEquipe $document;

    #[ORM\Column]
    private int $position;

    #[ORM\Column]
    private int $taille;

    #[ORM\Column(type: Types::BLOB)]
    private mixed $contenu;

    public function __construct(DocumentEquipe $document, int $position, string $contenu)
    {
        $this->document = $document;
        $this->position = $position;
        $this->taille = \strlen($contenu);
        $this->contenu = $contenu;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDocument(): DocumentEquipe
    {
        return $this->document;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getTaille(): int
    {
        return $this->taille;
    }

    public function getContenu(): string
    {
        if (\is_resource($this->contenu)) {
            rewind($this->contenu);

            return stream_get_contents($this->contenu);
        }

        return $this->contenu;
    }
}
