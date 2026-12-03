<?php

namespace App\Tests\Unit\Service;

use App\Entity\Movie;
use App\Entity\WatchlistItem;
use App\Enum\WatchStatus;
use App\Service\WatchlistCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * TEST UNITAIRE : logique métier de la liste (durée totale), sans base de données ni noyau Symfony.
 */
final class WatchlistCalculatorTest extends TestCase
{
    private WatchlistCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new WatchlistCalculator();
    }

    private function item(int $duree, WatchStatus $status): WatchlistItem
    {
        return (new WatchlistItem())
            ->setMovie((new Movie())->setDuree($duree))
            ->setStatus($status);
    }

    public function testTotalMinutesDependsOnTheSelectedStatus(): void
    {
        $items = [
            $this->item(120, WatchStatus::ToWatch),
            $this->item(90, WatchStatus::ToWatch),
            $this->item(100, WatchStatus::Watched),
        ];

        self::assertSame(210, $this->calculator->totalMinutes($items, WatchStatus::ToWatch));
        self::assertSame(100, $this->calculator->totalMinutes($items, WatchStatus::Watched));
        self::assertSame(310, $this->calculator->totalMinutes($items));
    }

    public function testTotalMinutesOfAnEmptyListIsZero(): void
    {
        self::assertSame(0, $this->calculator->totalMinutes([], WatchStatus::ToWatch));
    }

    #[DataProvider('durationProvider')]
    public function testFormatMinutes(int $minutes, string $expected): void
    {
        self::assertSame($expected, $this->calculator->formatMinutes($minutes));
    }

    /** @return iterable<string, array{int, string}> */
    public static function durationProvider(): iterable
    {
        yield 'zéro' => [0, '0 min'];
        yield 'moins d\'une heure' => [45, '45 min'];
        yield 'heure pile' => [120, '2 h 00 min'];
        yield 'heures et minutes' => [125, '2 h 05 min'];
        yield 'valeur négative ramenée à 0' => [-10, '0 min'];
    }

    public function testSummaryContainsCountAndDurationForBothLists(): void
    {
        $summary = $this->calculator->summary([
            $this->item(120, WatchStatus::ToWatch),
            $this->item(95, WatchStatus::Watched),
            $this->item(60, WatchStatus::Watched),
        ]);

        self::assertSame(['count' => 1, 'minutes' => 120, 'label' => '2 h 00 min'], $summary['to_watch']);
        self::assertSame(['count' => 2, 'minutes' => 155, 'label' => '2 h 35 min'], $summary['watched']);
    }

    public function testChangingTheStatusOfAnItemMovesItsDurationToTheOtherList(): void
    {
        $item = $this->item(100, WatchStatus::ToWatch);
        self::assertSame(100, $this->calculator->totalMinutes([$item], WatchStatus::ToWatch));

        $item->setStatus(WatchStatus::Watched);

        self::assertSame(0, $this->calculator->totalMinutes([$item], WatchStatus::ToWatch));
        self::assertSame(100, $this->calculator->totalMinutes([$item], WatchStatus::Watched));
    }
}
