<?php

namespace App\Service;

use App\Entity\WatchlistItem;
use App\Enum\WatchStatus;

/**
 * Logique métier pure (sans accès base de données) : durée totale d'une liste
 * et mise en forme de cette durée. Facile à tester unitairement.
 */
final class WatchlistCalculator
{
    /**
     * Durée totale en minutes des films ayant l'état demandé
     * (tous les éléments si $status vaut null).
     *
     * @param iterable<WatchlistItem> $items
     */
    public function totalMinutes(iterable $items, ?WatchStatus $status = null): int
    {
        $total = 0;
        foreach ($items as $item) {
            if (null !== $status && $item->getStatus() !== $status) {
                continue;
            }
            $total += max(0, (int) $item->getMovie()?->getDuree());
        }

        return $total;
    }

    /**
     * @param iterable<WatchlistItem> $items
     */
    public function count(iterable $items, WatchStatus $status): int
    {
        $count = 0;
        foreach ($items as $item) {
            if ($item->getStatus() === $status) {
                ++$count;
            }
        }

        return $count;
    }

    /**
     * 0 => « 0 min », 45 => « 45 min », 120 => « 2 h 00 min », 125 => « 2 h 05 min ».
     */
    public function formatMinutes(int $minutes): string
    {
        $minutes = max(0, $minutes);
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if (0 === $hours) {
            return sprintf('%d min', $rest);
        }

        return sprintf('%d h %02d min', $hours, $rest);
    }

    /**
     * Récapitulatif des deux listes, utilisé par la page « Ma Liste » et par
     * la réponse JSON du basculement.
     *
     * @param iterable<WatchlistItem> $items
     *
     * @return array<string, array{count: int, minutes: int, label: string}>
     */
    public function summary(iterable $items): array
    {
        if (!is_array($items)) {
            $items = iterator_to_array($items, false);
        }

        $summary = [];
        foreach (WatchStatus::cases() as $status) {
            $minutes = $this->totalMinutes($items, $status);
            $summary[$status->value] = [
                'count' => $this->count($items, $status),
                'minutes' => $minutes,
                'label' => $this->formatMinutes($minutes),
            ];
        }

        return $summary;
    }
}
