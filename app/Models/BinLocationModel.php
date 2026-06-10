<?php

namespace App\Models;

use CodeIgniter\Model;

class BinLocationModel extends Model
{
    protected $table      = 'bin_locations';
    protected $primaryKey = 'id';
    protected $allowedFields = ['zone_id', 'lat', 'lng', 'label', 'is_active'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    public function getActiveByZone(int $zoneId)
    {
        return $this->where('zone_id', $zoneId)
                    ->where('is_active', 1)
                    ->findAll();
    }

    public function getAllActive()
    {
        return $this->where('is_active', 1)->findAll();
    }
}
