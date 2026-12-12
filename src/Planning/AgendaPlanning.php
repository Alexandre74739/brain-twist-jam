<?php

namespace App\Planning;

final readonly class AgendaPlanning
{
    private const string FORMAT = 'Ymd\THis\Z';

    public function exporter(Planning $planning, string $lien): string
    {
        $utc = new \DateTimeZone('UTC');
        $horodatage = $planning->maintenant->setTimezone($utc)->format(self::FORMAT);
        $lignes = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Brain Twist Jam//Planning//FR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            $this->plier('X-WR-CALNAME:'.$this->echapper('Brain Twist Jam '.$planning->edition->getAnnee())),
        ];

        foreach ($planning->elements as $element) {
            $fin = $element->fin ?? $element->debut;
            $description = $element->masque ? 'Ce twist reste secret jusqu\'à sa révélation.' : (string) $element->description;

            array_push(
                $lignes,
                'BEGIN:VEVENT',
                \sprintf('UID:%s-%d@braintwistjam', $element->id, $planning->edition->getAnnee()),
                'DTSTAMP:'.$horodatage,
                'DTSTART:'.$element->debut->setTimezone($utc)->format(self::FORMAT),
                'DTEND:'.$fin->setTimezone($utc)->format(self::FORMAT),
                $this->plier('SUMMARY:'.$this->echapper($element->titre)),
                $this->plier('DESCRIPTION:'.$this->echapper(trim($description."\n\n".$lien))),
                $this->plier('URL:'.$lien),
                'END:VEVENT',
            );
        }

        $lignes[] = 'END:VCALENDAR';

        return implode("\r\n", $lignes)."\r\n";
    }

    private function echapper(string $texte): string
    {
        return str_replace(["\\", ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $texte);
    }

    private function plier(string $ligne): string
    {
        $morceaux = [];

        while (\strlen($ligne) > 75) {
            $coupe = 75;
            while ($coupe > 0 && 0x80 === (\ord($ligne[$coupe]) & 0xC0)) {
                --$coupe;
            }
            $morceaux[] = substr($ligne, 0, $coupe);
            $ligne = ' '.substr($ligne, $coupe);
        }

        $morceaux[] = $ligne;

        return implode("\r\n", $morceaux);
    }
}
