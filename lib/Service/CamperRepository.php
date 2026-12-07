<?php
namespace OCA\Journeys\Service;

use OCA\Journeys\Model\Campsite;
use OCA\Journeys\Model\DayRoute;
use OCA\Journeys\Model\RoutePoint;
use OCP\DB\QueryBuilder\IParameter;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/** Camper persistence. Callers authorize the parent journal before using it. */
class CamperRepository {
    public function __construct(private IDBConnection $db) {}

    /** @return list<DayRoute> */
    public function listRoutes(int $journalId): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('r.journal_id', 'r.route_date', 'p.route_id', 'p.sort_order', 'p.lat', 'p.lon', 'p.label')
            ->selectAlias('r.id', 'day_route_id')
            ->selectAlias('p.id', 'point_id')
            ->from('journeys_day_routes', 'r')
            ->leftJoin('r', 'journeys_route_points', 'p', $qb->expr()->eq('p.route_id', 'r.id'))
            ->where($this->equals($qb, 'r.journal_id', $journalId))
            ->orderBy('r.route_date', 'ASC')
            ->addOrderBy('p.sort_order', 'ASC');
        $routes = [];
        foreach ($qb->executeQuery()->fetchAll() as $row) {
            $id = (int)$row['day_route_id'];
            $route = $routes[$id] ??= DayRoute::fromRow(['id' => $id] + $row);
            if ($row['point_id'] !== null) {
                $route->points[] = RoutePoint::fromRow(['id' => $row['point_id']] + $row);
            }
        }
        return array_values($routes);
    }

    public function routeExists(int $journalId, int $routeId): bool {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id')->from('journeys_day_routes')
            ->where($this->equals($qb, 'journal_id', $journalId))
            ->andWhere($this->equals($qb, 'id', $routeId));
        return $qb->executeQuery()->fetch() !== false;
    }

    public function routeIdForDate(int $journalId, string $date): ?int {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id')->from('journeys_day_routes')
            ->where($this->equals($qb, 'journal_id', $journalId))
            ->andWhere($qb->expr()->eq('route_date', $qb->createNamedParameter($date)));
        $row = $qb->executeQuery()->fetch();
        return $row !== false ? (int)$row['id'] : null;
    }

    /** Replace route points in order. Caller owns the journal write lock and transaction. */
    public function saveRoute(int $journalId, ?int $routeId, string $date, array $points): DayRoute {
        if ($routeId === null) {
            $routeId = $this->insert('journeys_day_routes', ['journal_id' => $journalId, 'route_date' => $date]);
        } else {
            $this->update('journeys_day_routes', $routeId, ['route_date' => $date]);
            $this->deleteByIds('journeys_route_points', 'route_id', [$routeId]);
        }

        $route = new DayRoute($routeId, $journalId, $date);
        foreach ($points as $order => $point) {
            $row = ['route_id' => $routeId, 'sort_order' => $order] + $point;
            $row['id'] = $this->insert('journeys_route_points', $row);
            $route->points[] = RoutePoint::fromRow($row);
        }
        return $route;
    }

    public function deleteRoute(int $routeId): void {
        $this->deleteByIds('journeys_route_points', 'route_id', [$routeId]);
        $this->deleteByIds('journeys_day_routes', 'id', [$routeId]);
    }

    public function deleteRoutesForJournal(int $journalId): void {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id')->from('journeys_day_routes')->where($this->equals($qb, 'journal_id', $journalId));
        $ids = array_map(static fn(array $row): int => (int)$row['id'], $qb->executeQuery()->fetchAll());
        $this->deleteByIds('journeys_route_points', 'route_id', $ids);
        $this->deleteByIds('journeys_day_routes', 'journal_id', [$journalId]);
    }

    /** @return list<Campsite> */
    public function listCampsites(int $journalId, ?int $entryId = null): array {
        $qb = $this->campsitesInJournal($journalId);
        if ($entryId !== null) {
            $qb->andWhere($this->equals($qb, 'c.entry_id', $entryId));
        }
        $qb->orderBy('e.entry_date', 'ASC')->addOrderBy('c.id', 'ASC');
        return array_map(Campsite::fromRow(...), $qb->executeQuery()->fetchAll());
    }

    public function campsiteExists(int $journalId, int $id): bool {
        $qb = $this->campsitesInJournal($journalId);
        return $qb->andWhere($this->equals($qb, 'c.id', $id))->executeQuery()->fetch() !== false;
    }

    public function entryExists(int $journalId, int $entryId): bool {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id')->from('journeys_journal_entries')
            ->where($this->equals($qb, 'journal_id', $journalId))
            ->andWhere($this->equals($qb, 'id', $entryId));
        return $qb->executeQuery()->fetch() !== false;
    }

    public function saveCampsite(?int $id, array $row): Campsite {
        if ($id === null) {
            $id = $this->insert('journeys_campsites', $row);
        } else {
            $this->update('journeys_campsites', $id, $row);
        }
        return Campsite::fromRow(['id' => $id] + $row);
    }

    public function deleteCampsite(int $id): void {
        $this->deleteByIds('journeys_campsites', 'id', [$id]);
    }

    public function deleteCampsitesForEntries(array $entryIds): void {
        $this->deleteByIds('journeys_campsites', 'entry_id', $entryIds);
    }

    private function campsitesInJournal(int $journalId): IQueryBuilder {
        $qb = $this->db->getQueryBuilder();
        return $qb->select('c.*')->from('journeys_campsites', 'c')
            ->innerJoin('c', 'journeys_journal_entries', 'e', $qb->expr()->eq('e.id', 'c.entry_id'))
            ->where($this->equals($qb, 'e.journal_id', $journalId));
    }

    private function equals(IQueryBuilder $qb, string $column, int $id): string {
        return $qb->expr()->eq($column, $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT));
    }

    private function insert(string $table, array $values): int {
        $qb = $this->db->getQueryBuilder();
        $qb->insert($table);
        foreach ($values as $column => $value) {
            $qb->setValue($column, $this->parameter($qb, $value));
        }
        $qb->executeStatement();
        return (int)$qb->getLastInsertId();
    }

    private function update(string $table, int $id, array $values): void {
        $qb = $this->db->getQueryBuilder();
        $qb->update($table)->where($this->equals($qb, 'id', $id));
        foreach ($values as $column => $value) {
            $qb->set($column, $this->parameter($qb, $value));
        }
        $qb->executeStatement();
    }

    private function parameter(IQueryBuilder $qb, mixed $value): IParameter {
        return is_int($value)
            ? $qb->createNamedParameter($value, IQueryBuilder::PARAM_INT)
            : $qb->createNamedParameter(is_float($value) ? (string)$value : $value);
    }

    private function deleteByIds(string $table, string $column, array $ids): void {
        foreach (array_chunk($ids, 500) as $chunk) {
            $qb = $this->db->getQueryBuilder();
            $qb->delete($table)
                ->where($qb->expr()->in($column, $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)));
            $qb->executeStatement();
        }
    }
}
