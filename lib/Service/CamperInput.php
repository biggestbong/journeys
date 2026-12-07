<?php
namespace OCA\Journeys\Service;

use InvalidArgumentException;

/** Validation for manual trip, campsite and route input. */
final class CamperInput {
    public const MAX_ROUTE_POINTS = 100;

    /** @return array{title:string, description:?string, tripStartDate:?string, tripEndDate:?string} */
    public static function trip(array $input): array {
        $start = self::optionalDate($input['startDate'] ?? null);
        $end = self::optionalDate($input['endDate'] ?? null);
        if ($start !== null && $end !== null && $end < $start) {
            throw new InvalidArgumentException('End date must be on or after start date.');
        }
        return [
            'title' => self::text($input['title'] ?? null, 255, 'Enter a trip title (up to 255 characters).', true),
            'description' => self::text($input['description'] ?? null, 10000, 'Description is limited to 10,000 characters.'),
            'tripStartDate' => $start,
            'tripEndDate' => $end,
        ];
    }

    public static function date(mixed $value): string {
        if (!is_string($value)
            || !preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $value, $parts)
            || (int)$parts[1] < 1000
            || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
            throw new InvalidArgumentException('Enter a valid date.');
        }
        return $value;
    }

    /** @return array{date:string, points:list<array{lat:float, lon:float, label:?string}>} */
    public static function route(array $input): array {
        $date = self::date($input['date'] ?? null);
        $points = $input['points'] ?? null;
        if (!is_array($points) || !array_is_list($points) || count($points) < 2 || count($points) > self::MAX_ROUTE_POINTS) {
            throw new InvalidArgumentException('A route needs a start and destination and may contain up to 100 points.');
        }
        $validated = [];
        foreach ($points as $point) {
            if (!is_array($point)) {
                throw new InvalidArgumentException('Enter valid GPS coordinates.');
            }
            $validated[] = self::coordinates($point) + [
                'label' => self::text($point['label'] ?? null, 255, 'Place names are limited to 255 characters.'),
            ];
        }
        return ['date' => $date, 'points' => $validated];
    }

    public static function campsite(array $input): array {
        $entry = $input['entryId'] ?? null;
        $entryId = is_int($entry) || is_string($entry)
            ? filter_var($entry, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        if ($entryId === false) {
            throw new InvalidArgumentException('Select a journal entry for the campsite.');
        }
        $price = $input['nightlyPrice'] ?? null;
        $currency = self::text($input['currency'] ?? null, 3, 'Enter a three-letter currency code.');
        $currency = $currency === null ? null : strtoupper($currency);
        if ($price === '' || $price === null) {
            if ($currency !== null) {
                throw new InvalidArgumentException('Enter a price and currency together.');
            }
            $price = null;
        } else {
            if (!is_string($price) && !is_int($price) && !is_float($price)) {
                throw new InvalidArgumentException('Enter a non-negative price with up to three decimal places.');
            }
            $price = str_replace(',', '.', trim((string)$price));
            if (!preg_match('/\A[0-9]{1,9}(?:\.[0-9]{1,3})?\z/', $price)) {
                throw new InvalidArgumentException('Enter a non-negative price with up to three decimal places.');
            }
            if ($currency === null || !preg_match('/\A[A-Z]{3}\z/', $currency)) {
                throw new InvalidArgumentException('Enter a three-letter currency code.');
            }
        }
        return [
            'entry_id' => $entryId,
            'name' => self::text($input['name'] ?? null, 255, 'Enter a campsite name (up to 255 characters).', true),
            'nightly_price' => $price,
            'currency' => $currency,
            'amenities' => self::text($input['amenities'] ?? null, 10000, 'Amenities are limited to 10,000 characters.'),
        ] + self::coordinates($input);
    }

    /** @return array{lat:float, lon:float} */
    private static function coordinates(array $input): array {
        return [
            'lat' => self::coordinate($input['lat'] ?? null, 90),
            'lon' => self::coordinate($input['lon'] ?? null, 180),
        ];
    }

    private static function coordinate(mixed $value, int $limit): float {
        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }
        if (!is_numeric($value)) {
            throw new InvalidArgumentException('Enter valid GPS coordinates.');
        }
        $number = (float)$value;
        if (!is_finite($number) || abs($number) > $limit) {
            throw new InvalidArgumentException('Latitude must be between −90 and 90 and longitude between −180 and 180.');
        }
        return $number;
    }

    private static function optionalDate(mixed $value): ?string {
        return ($value === '' || $value === null) ? null : self::date($value);
    }

    private static function text(mixed $value, int $length, string $message, bool $required = false): ?string {
        if ($value === null && !$required) {
            return null;
        }
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
            throw new InvalidArgumentException($message);
        }
        $value = trim($value);
        if (mb_strlen($value) > $length || ($required && $value === '')) {
            throw new InvalidArgumentException($message);
        }
        return $value === '' ? null : $value;
    }
}
