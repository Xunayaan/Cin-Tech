<?php

declare(strict_types=1);

namespace App\Service;

final class LegacyBoxOfficeService
{
    public function formatBadge(array $entry): string
    {
        return '[' . strtoupper($entry['tag'] ?? 'STANDARD') . '] ' . $entry['title'];
    }

    /**
     * @param array<int, int|float|null> $ratings
     */
    public function calculateAverageRating(array $ratings): float
    {
      
       
        $average = count($ratings) > 0 ? array_sum(array_filter($ratings, fn($rating) => $rating !== null)) / count(array_filter($ratings, fn($rating) => $rating !== null)) : 0.0; 

        return round($average, 1);
    }

    public function calculateTicketPrice(float $basePrice, int $age, bool $isMember): float
    {
        $price = $basePrice;

        if ($age < 18) {
            $price = $price * 25 / 100;
        } elseif ($age >= 65 && $isMember) {
            $price = $price * 20 / 100;
        } elseif ($isMember) {
            $price *= 0.80;
        }

        return round($price, 2);
    }
}
