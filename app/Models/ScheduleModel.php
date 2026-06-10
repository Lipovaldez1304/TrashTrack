<?php

namespace App\Models;

use CodeIgniter\Model;

class ScheduleModel extends Model
{
    protected $table      = 'schedules';
    protected $primaryKey = 'id';
    protected $allowedFields = ['zone_id', 'day_of_week', 'collection_time', 'is_active'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    public function getFullSchedule(): array
    {
        return $this->db->table('schedules s')
            ->select('s.*, z.name as zone_name, z.description as zone_description')
            ->join('zones z', 'z.id = s.zone_id')
            ->where('s.is_active', 1)
            ->orderBy('FIELD(s.day_of_week, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday")')
            ->get()->getResultArray();
    }

    public function getTodaySchedule(): ?array
    {
        $day = date('l'); // e.g. "Monday"
        return $this->db->table('schedules s')
            ->select('s.*, z.name as zone_name, z.id as zone_id')
            ->join('zones z', 'z.id = s.zone_id')
            ->where('s.day_of_week', $day)
            ->where('s.is_active', 1)
            ->get()->getRowArray() ?: null;
    }
}
