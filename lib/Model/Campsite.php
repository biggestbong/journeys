<?php
namespace OCA\Journeys\Model;

/** A campsite recorded in a journal entry. Access follows the parent journal. */
class Campsite {
    public function __construct(
        public int $id,
        public int $entryId,
        public string $name,
        public float $lat,
        public float $lon,
        public ?string $nightlyPrice = null,
        public ?string $currency = null,
        public ?string $amenities = null,
    ) {}

    public static function fromRow(array $row): self {
        return new self(
            (int)$row['id'],
            (int)$row['entry_id'],
            (string)$row['name'],
            (float)$row['lat'],
            (float)$row['lon'],
            isset($row['nightly_price']) ? (string)$row['nightly_price'] : null,
            $row['currency'] ?? null,
            $row['amenities'] ?? null,
        );
    }
}
