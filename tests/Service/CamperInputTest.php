<?php

use OCA\Journeys\Model\Journal;
use OCA\Journeys\Service\CamperInput;
use PHPUnit\Framework\TestCase;

class CamperInputTest extends TestCase {
    public function testTripDatesAndLegacyJournalHydration(): void {
        self::assertSame([
            'title' => 'North Sea',
            'description' => null,
            'tripStartDate' => '2028-02-29',
            'tripEndDate' => null,
        ], CamperInput::trip(['title' => ' North Sea ', 'startDate' => '2028-02-29', 'endDate' => '']));
        $journal = Journal::fromRow(['id' => '6', 'user_id' => 'owner', 'title' => 'Old trip', 'start_date' => '2025-04-01']);
        self::assertSame('2025-04-01', $journal->startDate);
        self::assertNull($journal->tripStartDate);
        self::assertNull($journal->tripEndDate);
    }

    public function testRejectsReversedDates(): void {
        $this->expectExceptionMessage('End date must be on or after start date.');
        CamperInput::trip(['title' => 'Trip', 'startDate' => '2028-03-01', 'endDate' => '2028-02-29']);
    }

    /** @dataProvider invalidDates */
    public function testRejectsInvalidDates(mixed $date): void {
        $this->expectException(InvalidArgumentException::class);
        CamperInput::date($date);
    }

    public static function invalidDates(): array {
        return [[null], [[]], ['2026-02-29'], ['2028-2-29'], ['2028-02-29T00:00'], ['0000-01-01']];
    }

    public function testRouteKeepsPointOrderAndZeroCoordinates(): void {
        $route = CamperInput::route(['date' => '2026-11-23', 'points' => [
            ['label' => ' Home ', 'lat' => '0,0', 'lon' => '0'],
            ['label' => ' ', 'lat' => '45.2', 'lon' => '-2,3'],
            ['label' => ' Coast ', 'lat' => -90, 'lon' => 180],
        ]]);
        self::assertSame([
            ['lat' => 0.0, 'lon' => 0.0, 'label' => 'Home'],
            ['lat' => 45.2, 'lon' => -2.3, 'label' => null],
            ['lat' => -90.0, 'lon' => 180.0, 'label' => 'Coast'],
        ], $route['points']);
    }

    /** @dataProvider invalidPoints */
    public function testRejectsInvalidPoints(array $points): void {
        $this->expectException(InvalidArgumentException::class);
        CamperInput::route(['date' => '2026-11-23', 'points' => $points]);
    }

    public static function invalidPoints(): array {
        $valid = ['lat' => 0, 'lon' => 0];
        return [
            [[]],
            [[$valid]],
            [array_fill(0, 101, $valid)],
            [['start' => $valid, 'end' => $valid]],
            [[$valid, ['lat' => '91', 'lon' => 0]]],
            [[$valid, ['lat' => 0, 'lon' => '1e999']]],
            [[$valid, ['lat' => false, 'lon' => 180]]],
        ];
    }

    public function testCampsitePricesRemainDecimalAndOptional(): void {
        $base = ['entryId' => '5', 'name' => ' Meadow ', 'lat' => '0', 'lon' => '-180'];
        $free = CamperInput::campsite($base + ['nightlyPrice' => '0,000', 'currency' => 'eur', 'amenities' => ' Water ']);
        self::assertSame(5, $free['entry_id']);
        self::assertSame('Meadow', $free['name']);
        self::assertSame('0.000', $free['nightly_price']);
        self::assertSame('EUR', $free['currency']);
        self::assertSame('Water', $free['amenities']);
        self::assertNull(CamperInput::campsite($base)['nightly_price']);
        self::assertNull(CamperInput::campsite($base)['currency']);
    }

    /** @dataProvider invalidPrices */
    public function testRejectsInvalidPriceCurrencyPairs(mixed $price, mixed $currency): void {
        $this->expectException(InvalidArgumentException::class);
        CamperInput::campsite([
            'entryId' => 5, 'name' => 'Meadow', 'lat' => 0, 'lon' => 0,
            'nightlyPrice' => $price, 'currency' => $currency,
        ]);
    }

    public static function invalidPrices(): array {
        return [[-1, 'EUR'], ['1000000000', 'EUR'], ['20.0001', 'EUR'], ['20', null], ['', 'EUR'], ['20', 'E12'], [[], 'EUR']];
    }
}
