<?php
namespace OCA\Journeys\Model;

/** An ordered start, stop, or destination on a daily route. */
class RoutePoint {
    public function __construct(
        public int $id,
        public int $routeId,
        public int $sortOrder,
        public float $lat,
        public float $lon,
        public ?string $label = null,
    ) {}

    public static function fromRow(array $row): self {
        return new self(
            (int)$row['id'],
            (int)$row['route_id'],
            (int)$row['sort_order'],
            (float)$row['lat'],
            (float)$row['lon'],
            $row['label'] ?? null,
        );
    }
}
