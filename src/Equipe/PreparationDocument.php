<?php

namespace App\Equipe;

use App\Entity\DocumentEquipe;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class PreparationDocument
{
    public function __construct(
        #[Assert\NotNull(message: 'Choisis une catégorie.')]
        public ?CategorieDocument $categorie = null,

        #[Assert\NotBlank(message: 'Le fichier n\'a pas de nom.')]
        #[Assert\Length(max: 255, maxMessage: 'Le nom du fichier est trop long.')]
        public string $nomFichier = '',

        #[Assert\Positive(message: 'Ce fichier est vide.')]
        #[Assert\LessThanOrEqual(value: FormatsDocument::TAILLE_ORIGINALE_MAX, message: 'Ce fichier dépasse 200 Mo : il est trop volumineux.')]
        public int $tailleOriginale = 0,

        #[Assert\Positive(message: 'Ce fichier est vide.')]
        #[Assert\LessThanOrEqual(value: FormatsDocument::TAILLE_MAX, message: 'Ce fichier dépasse 20 Mo, même après conversion.')]
        public int $tailleStockee = 0,

        #[Assert\Choice(choices: [DocumentEquipe::COMPRESSION_GZIP], message: 'Cette compression n\'est pas prise en charge.')]
        public ?string $compression = null,
    ) {}
}
