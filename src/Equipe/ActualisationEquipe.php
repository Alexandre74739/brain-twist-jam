<?php

namespace App\Equipe;

use App\Entity\Equipe;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Service\ResetInterface;

final class ActualisationEquipe implements ResetInterface
{
    public const string EVENEMENT = 'actualisation';

    private array $zones = [];

    public function __construct(
        private readonly PublicationDiscussion $publication,
    ) {}

    public function signaler(Equipe $equipe, ZoneEquipe ...$zones): void
    {
        if (null === $equipe->getId() || !$this->publication->estActive()) {
            return;
        }

        $canal = PublicationDiscussion::canal($equipe);
        foreach ($zones as $zone) {
            $this->zones[$canal][$zone->value] = true;
        }
    }

    #[AsEventListener(KernelEvents::TERMINATE)]
    public function diffuser(): void
    {
        $zones = $this->zones;
        $this->zones = [];

        foreach ($zones as $canal => $noms) {
            $this->publication->diffuser($canal, self::EVENEMENT, ['zones' => array_keys($noms)]);
        }
    }

    public function reset(): void
    {
        $this->zones = [];
    }
}
