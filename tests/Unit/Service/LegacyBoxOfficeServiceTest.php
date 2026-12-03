<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\LegacyBoxOfficeService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LegacyBoxOfficeServiceTest extends TestCase
{
    public function testFormatBadgeUppercasesTag(): void
    {
        $service = new LegacyBoxOfficeService();

        self::assertSame('[PREMIUM] Dune', $service->formatBadge([
            'tag' => 'premium',
            'title' => 'Dune',
        ]));
    }

    public function testFormatBadgeUsesStandardTagWhenMissing(): void
    {
        $service = new LegacyBoxOfficeService();

        self::assertSame('[STANDARD] Dune', $service->formatBadge([
            'title' => 'Dune',
        ]));
    }

    public function testCalculateAverageRatingIgnoresNullRatingsAndRoundsToOneDecimal(): void
    {
        $service = new LegacyBoxOfficeService();

        self::assertSame(4.0, $service->calculateAverageRating([4.3, null, 3.6]));
    }

    public function testCalculateAverageRatingReturnsZeroWhenThereAreNoRatings(): void
    {
        $service = new LegacyBoxOfficeService();

        self::assertSame(0.0, $service->calculateAverageRating([]));
    }

    #[DataProvider('ticketPriceCases')]
    public function testCalculateTicketPrice(
        float $basePrice,
        int $age,
        bool $isMember,
        float $expectedPrice,
    ): void {
        $service = new LegacyBoxOfficeService();

        self::assertSame($expectedPrice, $service->calculateTicketPrice($basePrice, $age, $isMember));
    }

    public static function ticketPriceCases(): iterable
    {
        yield 'minor gets 75 percent discount' => [12.50, 17, false, 3.13];
        yield 'minor discount takes precedence over membership' => [12.50, 17, true, 3.13];
        yield 'adult member gets 20 percent discount' => [12.50, 18, true, 10.00];
        yield 'senior member gets 80 percent discount' => [12.50, 65, true, 2.50];
        yield 'senior non-member pays base price' => [12.50, 65, false, 12.50];
        yield 'non-member adult pays base price' => [12.50, 64, false, 12.50];
    }

}