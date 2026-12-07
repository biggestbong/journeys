<?php
namespace OCA\Journeys\Service;

use DomainException;
use OCA\Journeys\Exception\JournalNotFoundException;
use OCA\Journeys\Model\Campsite;
use OCA\Journeys\Model\DayRoute;
use OCA\Journeys\Model\Journal;
use OCA\Journeys\Model\JournalEntry;

class CamperService {
    public function __construct(private JournalService $journals, private CamperRepository $camper) {}

    public function listTrips(string $uid): array {
        return array_map($this->tripData(...), $this->journals->listJournals($uid));
    }

    public function getTrip(string $uid, int $id): array {
        $journal = $this->journals->getJournal($uid, $id);
        if ($journal === null) {
            throw new JournalNotFoundException();
        }
        return $this->tripData($journal) + [
            'entries' => array_map(static fn(JournalEntry $entry): array => [
                'id' => $entry->id,
                'date' => $entry->entryDate,
                'title' => $entry->title,
            ], $this->journals->listEntries($id, withPhotos: false, withCampsites: false)),
            'routes' => $this->camper->listRoutes($id),
            'campsites' => $this->camper->listCampsites($id),
        ];
    }

    public function saveTrip(string $uid, ?int $id, array $input): array {
        if ($id === null) {
            $fields = CamperInput::trip($input);
            $id = $this->journals->createJournal(
                $uid, $fields['title'], $fields['description'], $fields['tripStartDate'], $fields['tripEndDate'],
            );
        } else {
            $this->journals->withLockedJournal($uid, $id, function () use ($uid, $id, $input): void {
                $this->journals->updateJournal($uid, $id, CamperInput::trip($input));
            });
        }
        return $this->getTrip($uid, $id);
    }

    public function createEntry(string $uid, int $id, mixed $date): array {
        // This manual entry is created without fetching or attaching library photos.
        $date = CamperInput::date($date);
        $entryId = $this->journals->createEntry($uid, $id, $date);
        return ['id' => $entryId, 'date' => $date, 'title' => null];
    }

    public function saveRoute(string $uid, int $id, ?int $routeId, array $input): DayRoute {
        return $this->journals->withLockedJournal($uid, $id, function () use ($id, $routeId, $input): DayRoute {
            if ($routeId !== null && !$this->camper->routeExists($id, $routeId)) {
                throw new JournalNotFoundException();
            }
            ['date' => $date, 'points' => $points] = CamperInput::route($input);
            $existing = $this->camper->routeIdForDate($id, $date);
            if ($existing !== null && $existing !== $routeId) {
                throw new DomainException('This trip already has a route for that date.');
            }
            return $this->camper->saveRoute($id, $routeId, $date, $points);
        });
    }

    public function deleteRoute(string $uid, int $id, int $routeId): void {
        $this->journals->withLockedJournal($uid, $id, function () use ($id, $routeId): void {
            if (!$this->camper->routeExists($id, $routeId)) {
                throw new JournalNotFoundException();
            }
            $this->camper->deleteRoute($routeId);
        });
    }

    public function saveCampsite(string $uid, int $id, ?int $campsiteId, array $input): Campsite {
        return $this->journals->withLockedJournal($uid, $id, function () use ($id, $campsiteId, $input): Campsite {
            if ($campsiteId !== null && !$this->camper->campsiteExists($id, $campsiteId)) {
                throw new JournalNotFoundException();
            }
            $row = CamperInput::campsite($input);
            if (!$this->camper->entryExists($id, $row['entry_id'])) {
                throw new JournalNotFoundException();
            }
            return $this->camper->saveCampsite($campsiteId, $row);
        });
    }

    public function deleteCampsite(string $uid, int $id, int $campsiteId): void {
        $this->journals->withLockedJournal($uid, $id, function () use ($id, $campsiteId): void {
            if (!$this->camper->campsiteExists($id, $campsiteId)) {
                throw new JournalNotFoundException();
            }
            $this->camper->deleteCampsite($campsiteId);
        });
    }

    private function tripData(Journal $journal): array {
        return [
            'id' => $journal->id,
            'title' => $journal->title,
            'description' => $journal->description,
            'startDate' => $journal->tripStartDate,
            'endDate' => $journal->tripEndDate,
        ];
    }
}
