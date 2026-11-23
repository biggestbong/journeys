<?php
namespace OCA\Journeys\Model;

/** One route per local calendar date in a journal. Access follows the journal. */
class DayRoute {
    /**
     * Points are loaded in sort order: start, optional stops, destination.
     *
     * @var list<RoutePoint>
     */
    public array $points = [];

    public function __construct(
        public int $id,
        public int $journalId,
        public string $routeDate,   // 'Y-m-d'
    ) {}

    public static function fromRow(array $row): self {
        return new self(
            (int)$row['id'],
            (int)$row['journal_id'],
            (string)$row['route_date'],
        );
    }
}
