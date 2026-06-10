<?php

namespace App\Models;

use CodeIgniter\Model;

class RouteModel extends Model
{
    protected $table      = 'routes';
    protected $primaryKey = 'id';
    protected $allowedFields = ['schedule_id', 'date', 'status', 'driver_id', 'start_lat', 'start_lng', 'end_lat', 'end_lng', 'start_location', 'end_location'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    public function getTodayRoute()
    {
        $today = date('Y-m-d');
        return $this->where('date', $today)
                    ->whereIn('status', ['pending', 'in-progress'])
                    ->orderBy('id', 'DESC')
                    ->first();
    }

    public function getActiveRoute()
    {
        return $this->where('status', 'in-progress')
                    ->where('date', date('Y-m-d'))
                    ->first();
    }

    public function getRouteWithZone(int $routeId)
    {
        return $this->db->table('routes r')
            ->select('r.*, s.zone_id, s.collection_time, z.name as zone_name, u.name as driver_name')
            ->join('schedules s', 's.id = r.schedule_id', 'left')
            ->join('zones z', 'z.id = s.zone_id', 'left')
            ->join('users u', 'u.id = r.driver_id', 'left')
            ->where('r.id', $routeId)
            ->get()->getRowArray();
    }
}
