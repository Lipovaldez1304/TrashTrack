<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * TruckPositionModel
 *
 * Handles recording and querying truck GPS positions.
 *
 * At 1-second polling intervals each active route generates ~3 600 rows/hour.
 * The pruning strategy runs a DELETE only every 60th insert (≈once per minute)
 * rather than on every single INSERT — avoids hammering the DB at 1 Hz.
 */
class TruckPositionModel extends Model
{
    protected $table         = 'truck_positions';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['driver_id', 'route_id', 'lat', 'lng', 'recorded_at'];
    protected $useTimestamps = false;

    // Keep a rolling window of this many points per route
    private const MAX_POINTS   = 3600;   // ~1 hour at 1 Hz

    // Only prune every N inserts to avoid running DELETE on every tick
    private const PRUNE_EVERY  = 60;

    // Track insert count per route_id in this request lifecycle
    private static array $insertCount = [];

    // ── Get the single latest position for a route ──────────────────────────
    public function getLatestPosition(int $routeId): ?array
    {
        return $this->where('route_id', $routeId)
                    ->orderBy('recorded_at', 'DESC')
                    ->first();
    }

    // ── Get the full ordered path for a route ───────────────────────────────
    // Used by /api/map/today to build the traveled polyline.
    // Only returns lat/lng to keep the payload small.
    public function getPathForRoute(int $routeId): array
    {
        return $this->select('lat, lng, recorded_at')
                    ->where('route_id', $routeId)
                    ->orderBy('recorded_at', 'ASC')
                    ->findAll();
    }

    // ── Get only points recorded AFTER a given timestamp ────────────────────
    // Used by the ?since= optimisation in /api/map/today so clients only
    // download new tail points rather than the entire path on every poll.
    public function getPathSince(int $routeId, string $since): array
    {
        return $this->select('lat, lng, recorded_at')
                    ->where('route_id', $routeId)
                    ->where('recorded_at >', $since)
                    ->orderBy('recorded_at', 'ASC')
                    ->findAll();
    }

    // ── Record a new position ────────────────────────────────────────────────
    public function recordPosition(int $driverId, int $routeId, float $lat, float $lng): void
    {
        $this->insert([
            'driver_id'   => $driverId,
            'route_id'    => $routeId,
            'lat'         => $lat,
            'lng'         => $lng,
            'recorded_at' => date('Y-m-d H:i:s'),
        ]);

        // ── Batched pruning: only run DELETE every PRUNE_EVERY inserts ──────
        self::$insertCount[$routeId] = (self::$insertCount[$routeId] ?? 0) + 1;

        if (self::$insertCount[$routeId] % self::PRUNE_EVERY === 0) {
            $this->pruneOldPositions($routeId);
        }
    }

    // ── Remove oldest rows beyond the MAX_POINTS rolling window ─────────────
    private function pruneOldPositions(int $routeId): void
    {
        // Count current rows for this route
        $total = $this->where('route_id', $routeId)->countAllResults(false);

        if ($total <= self::MAX_POINTS) return; // nothing to prune

        // Find the id of the (total - MAX_POINTS)th oldest row
        $deleteCount = $total - self::MAX_POINTS;

        $oldest = $this->db
            ->table('truck_positions')
            ->select('id')
            ->where('route_id', $routeId)
            ->orderBy('recorded_at', 'ASC')
            ->limit($deleteCount)
            ->get()
            ->getResultArray();

        if (empty($oldest)) return;

        $ids = array_column($oldest, 'id');
        $this->db->table('truck_positions')
                 ->whereIn('id', $ids)
                 ->delete();
    }
}
