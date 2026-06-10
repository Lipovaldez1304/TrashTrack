<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table      = 'users';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'name', 'email', 'password_hash', 'role',
        'address', 'lat', 'lng', 'push_subscription',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    public function findByEmail(string $email)
    {
        return $this->where('email', $email)->first();
    }

    public function getDrivers()
    {
        return $this->where('role', 'driver')->findAll();
    }

    public function getResidentsWithLocation()
    {
        return $this->where('role', 'resident')
                    ->where('lat IS NOT NULL')
                    ->where('lng IS NOT NULL')
                    ->findAll();
    }

    public function getResidentsWithSubscription()
    {
        return $this->where('role', 'resident')
                    ->where('push_subscription IS NOT NULL')
                    ->findAll();
    }
}
