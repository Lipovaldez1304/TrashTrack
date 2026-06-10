<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\RouteModel;
use App\Models\BinLocationModel;
use App\Models\CollectionModel;
use App\Models\TruckPositionModel;
use App\Models\ScheduleModel;
use CodeIgniter\RESTful\ResourceController;

class ApiController extends ResourceController
{
    protected $format = 'json';

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function jsonOk(array $data = [], string $message = 'OK')
    {
        return $this->response->setJSON(['success' => true, 'message' => $message, 'data' => $data]);
    }

    private function jsonError(string $message, int $code = 400)
    {
        return $this->response->setStatusCode($code)->setJSON(['success' => false, 'message' => $message]);
    }

    private function authUser(): ?array
    {
        $session = session();
        if (!$session->get('logged_in')) return null;
        return [
            'id'   => $session->get('user_id'),
            'role' => $session->get('role'),
        ];
    }

    private function sanitizeLatLng(mixed $val): ?float
    {
        $f = filter_var($val, FILTER_VALIDATE_FLOAT);
        return ($f === false) ? null : $f;
    }

    // ─── Auth ─────────────────────────────────────────────────────────────────

    public function login()
    {
        $userModel = new UserModel();
        $email     = $this->request->getJSON(true)['email'] ?? $this->request->getPost('email');
        $password  = $this->request->getJSON(true)['password'] ?? $this->request->getPost('password');

        if (!$email || !$password) return $this->jsonError('Email and password required.');

        $user = $userModel->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return $this->jsonError('Invalid credentials.', 401);
        }

        session()->set([
            'logged_in' => true,
            'user_id'   => $user['id'],
            'name'      => $user['name'],
            'role'      => $user['role'],
        ]);

        return $this->jsonOk([
            'id'   => $user['id'],
            'name' => $user['name'],
            'role' => $user['role'],
        ], 'Login successful');
    }

    public function logout()
    {
        session()->destroy();
        return $this->jsonOk([], 'Logged out');
    }

    // ─── Map Today ────────────────────────────────────────────────────────────
    // GET /api/map/today
    // Called every 2 seconds by polling clients

    // ─── Map Today ────────────────────────────────────────────────────────────
    // GET /api/map/today
    // GET /api/map/today?since=2024-01-01+07:00:01   ← returns ONLY new path points
    //
    // The ?since= optimisation is the key to keeping 1-second polling cheap:
    // instead of returning thousands of path points on every tick, the client
    // passes back the timestamp of the last point it already received and the
    // server returns only the NEW tail.  realtime.js appends those to its
    // existing polyline rather than redrawing the whole thing.
    public function mapToday()
    {
        $routeModel    = new RouteModel();
        $binModel      = new BinLocationModel();
        $collModel     = new CollectionModel();
        $truckModel    = new TruckPositionModel();
        $scheduleModel = new ScheduleModel();

        $todaySchedule = $scheduleModel->getTodaySchedule();
        $todayRoute    = $routeModel->getTodayRoute();

        $serverTime = date('Y-m-d H:i:s');

        $response = [
            'route'        => null,
            'truck'        => null,
            'bins'         => [],
            'path'         => [],     // full path OR delta tail, depending on ?since=
            'path_delta'   => false,  // true when only the tail is returned
            'zone_name'    => $todaySchedule['zone_name'] ?? 'No collection today',
            'schedule'     => $todaySchedule,
            'server_time'  => $serverTime,
        ];

        if (!$todayRoute) {
            return $this->jsonOk($response, 'No active route today');
        }

        $response['route'] = $todayRoute;

        // ── Latest truck position ──────────────────────────────────────────
        $truck = $truckModel->getLatestPosition($todayRoute['id']);
        if ($truck) {
            $response['truck'] = [
                'lat'         => (float) $truck['lat'],
                'lng'         => (float) $truck['lng'],
                'recorded_at' => $truck['recorded_at'],
            ];
        }

        // ── Bins with collection status ────────────────────────────────────
        $zoneId      = $todaySchedule['zone_id'] ?? null;
        $bins        = $zoneId
            ? $binModel->getActiveByZone((int) $zoneId)
            : $binModel->getAllActive();
        $collections = $collModel->getByRoute($todayRoute['id']);

        $collMap = [];
        foreach ($collections as $c) {
            $collMap[$c['bin_location_id']] = $c;
        }

        foreach ($bins as $bin) {
            $coll   = $collMap[$bin['id']] ?? null;
            $status = $coll ? $coll['status'] : 'pending';
            $response['bins'][] = [
                'id'           => (int)   $bin['id'],
                'lat'          => (float) $bin['lat'],
                'lng'          => (float) $bin['lng'],
                'label'        => $bin['label'],
                'status'       => $status,
                'collected_at' => $coll['collected_at'] ?? null,
            ];
        }

        // ── Traveled path — full or delta ──────────────────────────────────
        // ?since=YYYY-MM-DD HH:MM:SS   → return only points recorded AFTER that ts
        // (no ?since param)             → return the complete path (first load)
        $since = $this->request->getGet('since');
        if ($since && preg_match('/^\d{4}-\d{2}-\d{2}[\sT]\d{2}:\d{2}:\d{2}$/', trim($since))) {
            $positions           = $truckModel->getPathSince($todayRoute['id'], trim($since));
            $response['path_delta'] = true;  // tell the client this is a tail-only payload
        } else {
            $positions = $truckModel->getPathForRoute($todayRoute['id']);
        }

        foreach ($positions as $pos) {
            $response['path'][] = [(float) $pos['lat'], (float) $pos['lng']];
        }

        return $this->jsonOk($response);
    }

    // ─── Truck Position ───────────────────────────────────────────────────────
    // POST /api/truck/position  { lat, lng, route_id }

    public function truckPosition()
    {
        $user = $this->authUser();
        if (!$user || $user['role'] !== 'driver') {
            return $this->jsonError('Unauthorized', 401);
        }

        $body    = $this->request->getJSON(true) ?? [];
        $lat     = $this->sanitizeLatLng($body['lat'] ?? null);
        $lng     = $this->sanitizeLatLng($body['lng'] ?? null);
        $routeId = (int)($body['route_id'] ?? 0);

        if (!$lat || !$lng || !$routeId) {
            return $this->jsonError('lat, lng, route_id required.');
        }

        $truckModel = new TruckPositionModel();
        $truckModel->recordPosition($user['id'], $routeId, $lat, $lng);

        // Trigger nearby check asynchronously (fire and forget via db flag)
        // Full push handled by /api/notifications/send-nearby
        return $this->jsonOk(['lat' => $lat, 'lng' => $lng], 'Position recorded');
    }

    // ─── Start / End Route ────────────────────────────────────────────────────

    public function startRoute()
    {
        $user = $this->authUser();
        if (!$user || $user['role'] !== 'driver') return $this->jsonError('Unauthorized', 401);

        $body    = $this->request->getJSON(true) ?? [];
        $routeId = (int)($body['route_id'] ?? 0);
        if (!$routeId) return $this->jsonError('route_id required.');

        $routeModel = new RouteModel();
        $routeModel->update($routeId, ['status' => 'in-progress', 'driver_id' => $user['id']]);

        return $this->jsonOk([], 'Route started');
    }

    public function endRoute()
    {
        $user = $this->authUser();
        if (!$user || $user['role'] !== 'driver') return $this->jsonError('Unauthorized', 401);

        $body    = $this->request->getJSON(true) ?? [];
        $routeId = (int)($body['route_id'] ?? 0);
        if (!$routeId) return $this->jsonError('route_id required.');

        $routeModel = new RouteModel();
        $routeModel->update($routeId, ['status' => 'completed']);

        return $this->jsonOk([], 'Route completed');
    }

    // ─── Bin Collect ──────────────────────────────────────────────────────────
    // POST /api/bin/collect { bin_location_id, route_id }

    public function binCollect()
    {
        $user = $this->authUser();
        if (!$user || $user['role'] !== 'driver') return $this->jsonError('Unauthorized', 401);

        $body  = $this->request->getJSON(true) ?? [];
        $binId = (int)($body['bin_location_id'] ?? 0);
        $routeId = (int)($body['route_id'] ?? 0);

        if (!$binId || !$routeId) return $this->jsonError('bin_location_id and route_id required.');

        $collModel = new CollectionModel();
        $collModel->markCollected($routeId, $binId, $user['id']);

        return $this->jsonOk(['bin_id' => $binId, 'status' => 'collected'], 'Bin marked as collected');
    }

    // ─── Schedule ─────────────────────────────────────────────────────────────

    public function schedule()
    {
        $scheduleModel = new ScheduleModel();
        return $this->jsonOk($scheduleModel->getFullSchedule());
    }

    public function scheduleToday()
    {
        $scheduleModel = new ScheduleModel();
        return $this->jsonOk($scheduleModel->getTodaySchedule() ?? []);
    }

    // ─── Resident Location ────────────────────────────────────────────────────
    // POST /api/resident/update-location { lat, lng }

    public function updateResidentLocation()
    {
        $user = $this->authUser();
        if (!$user) return $this->jsonOk([], 'Not logged in, skipped');

        $body = $this->request->getJSON(true) ?? [];
        $lat  = $this->sanitizeLatLng($body['lat'] ?? null);
        $lng  = $this->sanitizeLatLng($body['lng'] ?? null);

        if (!$lat || !$lng) return $this->jsonError('Invalid coordinates.');

        $userModel = new UserModel();
        $userModel->update($user['id'], ['lat' => $lat, 'lng' => $lng]);

        return $this->jsonOk(['lat' => $lat, 'lng' => $lng], 'Location updated');
    }

    // ─── Admin — Bin Management ───────────────────────────────────────────────

    public function addBin()
    {
        $user = $this->authUser();
        if (!$user || $user['role'] !== 'admin') return $this->jsonError('Unauthorized', 401);

        $body   = $this->request->getJSON(true) ?? [];
        $zoneId = (int)($body['zone_id'] ?? 0);
        $lat    = $this->sanitizeLatLng($body['lat'] ?? null);
        $lng    = $this->sanitizeLatLng($body['lng'] ?? null);
        $label  = trim($body['label'] ?? '');

        if (!$zoneId || !$lat || !$lng || !$label) {
            return $this->jsonError('zone_id, lat, lng, label required.');
        }

        $binModel = new BinLocationModel();
        $id = $binModel->insert([
            'zone_id'   => $zoneId,
            'lat'       => $lat,
            'lng'       => $lng,
            'label'     => $label,
            'is_active' => 1,
        ]);

        return $this->jsonOk(['id' => $id, 'lat' => $lat, 'lng' => $lng, 'label' => $label], 'Bin added');
    }

    public function deleteBin(int $id)
    {
        $user = $this->authUser();
        if (!$user || $user['role'] !== 'admin') return $this->jsonError('Unauthorized', 401);

        $binModel = new BinLocationModel();
        $binModel->update($id, ['is_active' => 0]);

        return $this->jsonOk([], 'Bin deactivated');
    }

    // ─── Admin — Route / Zone / Schedule ─────────────────────────────────────

    public function createRoute()
    {
        $user = $this->authUser();
        if (!$user || $user['role'] !== 'admin') return $this->jsonError('Unauthorized', 401);

        $body       = $this->request->getJSON(true) ?? [];
        $scheduleId = (int)($body['schedule_id'] ?? 0);
        $date       = $body['date'] ?? date('Y-m-d');
        $driverId   = (int)($body['driver_id'] ?? 0);
        $startLat   = $this->sanitizeLatLng($body['start_lat'] ?? null);
        $startLng   = $this->sanitizeLatLng($body['start_lng'] ?? null);
        $endLat     = $this->sanitizeLatLng($body['end_lat'] ?? null);
        $endLng     = $this->sanitizeLatLng($body['end_lng'] ?? null);
        $startLoc   = trim($body['start_location'] ?? '');
        $endLoc     = trim($body['end_location'] ?? '');

        if (!$scheduleId) return $this->jsonError('schedule_id required.');

        $routeModel = new RouteModel();
        $routeData = [
            'schedule_id' => $scheduleId,
            'date'        => $date,
            'status'      => 'pending',
            'driver_id'   => $driverId ?: null,
        ];

        // Add route coordinates and location names if provided
        if ($startLat && $startLng) {
            $routeData['start_lat'] = $startLat;
            $routeData['start_lng'] = $startLng;
        }
        if ($endLat && $endLng) {
            $routeData['end_lat'] = $endLat;
            $routeData['end_lng'] = $endLng;
        }
        if ($startLoc) {
            $routeData['start_location'] = $startLoc;
        }
        if ($endLoc) {
            $routeData['end_location'] = $endLoc;
        }

        $id = $routeModel->insert($routeData);

        return $this->jsonOk(['id' => $id], 'Route created');
    }

    public function createZone()
    {
        $user = $this->authUser();
        if (!$user || $user['role'] !== 'admin') return $this->jsonError('Unauthorized', 401);

        $body        = $this->request->getJSON(true) ?? [];
        $name        = trim($body['name'] ?? '');
        $description = trim($body['description'] ?? '');

        if (!$name) return $this->jsonError('Zone name required.');

        $db = \Config\Database::connect();
        $id = $db->table('zones')->insert(['name' => $name, 'description' => $description]);

        return $this->jsonOk(['id' => $db->insertID()], 'Zone created');
    }

    public function createSchedule()
    {
        $user = $this->authUser();
        if (!$user || $user['role'] !== 'admin') return $this->jsonError('Unauthorized', 401);

        $body       = $this->request->getJSON(true) ?? [];
        $zoneId     = (int)($body['zone_id'] ?? 0);
        $day        = $body['day_of_week'] ?? '';
        $time       = $body['collection_time'] ?? '07:00:00';
        $validDays  = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

        if (!$zoneId || !in_array($day, $validDays)) {
            return $this->jsonError('zone_id and valid day_of_week required.');
        }

        $scheduleModel = new ScheduleModel();
        $id = $scheduleModel->insert([
            'zone_id'         => $zoneId,
            'day_of_week'     => $day,
            'collection_time' => $time,
            'is_active'       => 1,
        ]);

        return $this->jsonOk(['id' => $id], 'Schedule created');
    }

    // ─── Push Notifications ───────────────────────────────────────────────────

    public function subscribe()
    {
        $user = $this->authUser();
        $body = $this->request->getJSON(true) ?? [];
        $sub  = $body['subscription'] ?? null;

        if (!$sub) return $this->jsonError('Subscription object required.');

        if ($user) {
            $userModel = new UserModel();
            $userModel->update($user['id'], ['push_subscription' => json_encode($sub)]);
        }

        return $this->jsonOk([], 'Subscribed');
    }

    public function sendNearby()
    {
        $body    = $this->request->getJSON(true) ?? [];
        $lat     = $this->sanitizeLatLng($body['lat'] ?? null);
        $lng     = $this->sanitizeLatLng($body['lng'] ?? null);

        if (!$lat || !$lng) return $this->jsonError('lat and lng required.');

        $userModel = new UserModel();
        $residents = $userModel->getResidentsWithSubscription();

        $notified = 0;
        foreach ($residents as $resident) {
            $resLat = (float)($resident['lat'] ?? 0);
            $resLng = (float)($resident['lng'] ?? 0);

            if (!$resLat || !$resLng) continue;

            $dist = $this->haversine($lat, $lng, $resLat, $resLng);

            if ($dist <= 200) {
                // Placeholder — actual web-push library call goes here
                // Requires: composer require minishlink/web-push
                log_message('info', "Notify resident #{$resident['id']} — truck is {$dist}m away");
                $notified++;
            }
        }

        return $this->jsonOk(['notified' => $notified], "Sent to $notified residents nearby");
    }

    // ─── Utility ──────────────────────────────────────────────────────────────

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $R  = 6371000; // metres
        $p1 = deg2rad($lat1);
        $p2 = deg2rad($lat2);
        $dp = deg2rad($lat2 - $lat1);
        $dl = deg2rad($lng2 - $lng1);

        $a = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;
        return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
