<?php

namespace App\Actu;

use App\Entity\Actu;
use App\Planning\ElementPlanning;
use App\Planning\Planning;
use App\Planning\TypeEvenement;
use App\Repository\ActuRepository;
use Psr\Clock\ClockInterface;

final readonly class FilActus
{
    public const string CATEGORIE_ACTU = 'actu';

    public const int TWISTS_MAX = 3;

    private const array TYPES_DU_PLANNING = [TypeEvenement::Annonce, TypeEvenement::Twist, TypeEvenement::Resultats];

    public function __construct(
        private ActuRepository $actus,
        private ClockInterface $horloge,
    ) {
    }

    /**
     * @return list<ElementFil>
     */
    public function construire(?Planning $planning): array
    {
        $maintenant = $this->horloge->now();

        return $this->assembler($this->actus->listerPubliees($maintenant), $planning?->elements ?? [], $maintenant);
    }

    /**
     * @param list<Actu>            $actus
     * @param list<ElementPlanning> $elementsPlanning
     *
     * @return list<ElementFil>
     */
    public function assembler(array $actus, array $elementsPlanning, \DateTimeImmutable $maintenant): array
    {
        $fil = array_map(static fn (Actu $actu) => new ElementFil(
            id: 'actu-'.$actu->getId(),
            date: $actu->getPublieeLe() ?? $actu->getCreeLe(),
            titre: (string) $actu->getTitre(),
            texte: $actu->getContenu(),
            actu: $actu,
        ), $actus);

        foreach ($elementsPlanning as $element) {
            if ($element->masque || $element->debut > $maintenant || !\in_array($element->type, self::TYPES_DU_PLANNING, true)) {
                continue;
            }

            $fil[] = $this->depuisPlanning($element);
        }

        usort($fil, static fn (ElementFil $a, ElementFil $b) => [$b->date, $b->id] <=> [$a->date, $a->id]);

        return $fil;
    }

    /**
     * @return list<ElementFil>
     */
    public function twistsReveles(?Planning $planning): array
    {
        $maintenant = $this->horloge->now();
        $reveles = array_filter(
            $planning?->elements ?? [],
            static fn (ElementPlanning $element) => TypeEvenement::Twist === $element->type && !$element->masque && $element->debut <= $maintenant,
        );

        return array_slice(array_values(array_map($this->depuisPlanning(...), $reveles)), 0, self::TWISTS_MAX);
    }

    private function depuisPlanning(ElementPlanning $element): ElementFil
    {
        return new ElementFil(
            id: 'planning-'.$element->id,
            date: $element->debut,
            titre: $element->titre,
            texte: $element->description,
            type: $element->type,
            evenement: str_starts_with($element->id, 'evenement-') ? (int) substr($element->id, 10) : null,
        );
    }
}
