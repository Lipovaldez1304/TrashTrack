<?php

namespace App\Models;

use CodeIgniter\Model;

class CollectionModel extends Model
{
    protected $table      = 'collections';
    protected $primaryKey = 'id';
    protected $allowedFields = ['route_id', 'bin_location_id', 'collected_at', 'driver_id', 'status'];
    protected $useTimestamps = false;

    public function getByRoute(int $routeId): array
    {
        return $this->where('route_id', $routeId)->findAll();
    }

    public function markCollected(int $routeId, int $binId, int $driverId): bool
    {
        $existing = $this->where('route_id', $routeId)
                         ->where('bin_location_id', $binId)
                         ->first();
        if ($existing) {
            return (bool) $this->update($existing['id'], [
                'status'       => 'collected',
                'collected_at' => date('Y-m-d H:i:s'),
                'driver_id'    => $driverId,
            ]);
        }
        return (bool) $this->insert([
            'route_id'        => $routeId,
            'bin_location_id' => $binId,
            'driver_id'       => $driverId,
            'status'          => 'collected',
            'collected_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    public function getHistory(): array
    {
        return $this->db->table('collections c')
            ->select('c.*, r.date, z.name as zone_name, u.name as driver_name, b.label as bin_label')
            ->join('routes r', 'r.id = c.route_id', 'left')
            ->join('schedules s', 's.id = r.schedule_id', 'left')
            ->join('zones z', 'z.id = s.zone_id', 'left')
            ->join('users u', 'u.id = c.driver_id', 'left')
            ->join('bin_locations b', 'b.id = c.bin_location_id', 'left')
            ->orderBy('c.collected_at', 'DESC')
            ->limit(200)
            ->get()->getResultArray();
    }
}
