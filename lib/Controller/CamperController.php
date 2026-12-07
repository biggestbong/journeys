<?php
namespace OCA\Journeys\Controller;

use DomainException;
use InvalidArgumentException;
use OCA\Journeys\Exception\JournalNotFoundException;
use OCA\Journeys\Service\CamperService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class CamperController extends Controller {
    public function __construct(
        string $appName,
        IRequest $request,
        private IUserSession $session,
        private CamperService $camper,
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(): JSONResponse {
        return $this->respond(fn(string $uid) => ['trips' => $this->camper->listTrips($uid)]);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function show(int $id): JSONResponse {
        return $this->respond(fn(string $uid) => ['trip' => $this->camper->getTrip($uid, $id)]);
    }

    #[NoAdminRequired]
    public function create(): JSONResponse {
        return $this->saveTrip(null);
    }

    #[NoAdminRequired]
    public function update(int $id): JSONResponse {
        return $this->saveTrip($id);
    }

    #[NoAdminRequired]
    public function createEntry(int $id): JSONResponse {
        return $this->respond(
            fn(string $uid) => ['entry' => $this->camper->createEntry($uid, $id, $this->request->getParam('date'))],
            Http::STATUS_CREATED,
        );
    }

    #[NoAdminRequired]
    public function createRoute(int $id): JSONResponse {
        return $this->saveRoute($id, null);
    }

    #[NoAdminRequired]
    public function updateRoute(int $id, int $routeId): JSONResponse {
        return $this->saveRoute($id, $routeId);
    }

    #[NoAdminRequired]
    public function destroyRoute(int $id, int $routeId): JSONResponse {
        return $this->respond(function (string $uid) use ($id, $routeId): array {
            $this->camper->deleteRoute($uid, $id, $routeId);
            return ['deleted' => true];
        });
    }

    #[NoAdminRequired]
    public function createCampsite(int $id): JSONResponse {
        return $this->saveCampsite($id, null);
    }

    #[NoAdminRequired]
    public function updateCampsite(int $id, int $campsiteId): JSONResponse {
        return $this->saveCampsite($id, $campsiteId);
    }

    #[NoAdminRequired]
    public function destroyCampsite(int $id, int $campsiteId): JSONResponse {
        return $this->respond(function (string $uid) use ($id, $campsiteId): array {
            $this->camper->deleteCampsite($uid, $id, $campsiteId);
            return ['deleted' => true];
        });
    }

    private function saveTrip(?int $id): JSONResponse {
        return $this->respond(
            fn(string $uid) => ['trip' => $this->camper->saveTrip($uid, $id, $this->fields('title', 'description', 'startDate', 'endDate'))],
            $id === null ? Http::STATUS_CREATED : Http::STATUS_OK,
        );
    }

    private function saveRoute(int $id, ?int $routeId): JSONResponse {
        return $this->respond(
            fn(string $uid) => ['route' => $this->camper->saveRoute($uid, $id, $routeId, $this->fields('date', 'points'))],
            $routeId === null ? Http::STATUS_CREATED : Http::STATUS_OK,
        );
    }

    private function saveCampsite(int $id, ?int $campsiteId): JSONResponse {
        return $this->respond(
            fn(string $uid) => ['campsite' => $this->camper->saveCampsite(
                $uid, $id, $campsiteId, $this->fields('entryId', 'name', 'lat', 'lon', 'nightlyPrice', 'currency', 'amenities'),
            )],
            $campsiteId === null ? Http::STATUS_CREATED : Http::STATUS_OK,
        );
    }

    private function fields(string ...$keys): array {
        $input = [];
        foreach ($keys as $key) {
            $input[$key] = $this->request->getParam($key);
        }
        return $input;
    }

    private function respond(callable $action, int $status = Http::STATUS_OK): JSONResponse {
        $uid = $this->session->getUser()?->getUID();
        if ($uid === null) {
            return new JSONResponse(['error' => 'Sign in to open the camper diary.'], Http::STATUS_UNAUTHORIZED);
        }
        try {
            return new JSONResponse($action($uid), $status);
        } catch (JournalNotFoundException) {
            return new JSONResponse(['error' => 'This trip or item is no longer available.'], Http::STATUS_NOT_FOUND);
        } catch (InvalidArgumentException $e) {
            return new JSONResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
        } catch (DomainException $e) {
            return new JSONResponse(['error' => $e->getMessage()], Http::STATUS_CONFLICT);
        }
    }
}
