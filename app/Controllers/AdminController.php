<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\RouteModel;
use App\Models\ScheduleModel;
use App\Models\BinLocationModel;
use App\Models\CollectionModel;
use CodeIgniter\Controller;

class AdminController extends Controller
{
    public function dashboard()
    {
        $routeModel      = new RouteModel();
        $collectionModel = new CollectionModel();
        $userModel       = new UserModel();
        $db             = \Config\Database::connect();

        $todayRoute = $routeModel->getTodayRoute();
        $totalBins  = 0;
        $collected  = 0;

        if ($todayRoute) {
            $cols      = $collectionModel->getByRoute($todayRoute['id']);
            $totalBins = count($cols);
            $collected = count(array_filter($cols, fn($c) => $c['status'] === 'collected'));
        }

        $data = [
            'title'       => 'Admin Dashboard — TrashTrack',
            'today_route' => $todayRoute,
            'total_bins'  => $totalBins,
            'collected'   => $collected,
            'drivers'     => $userModel->getDrivers(),
            'user_count'  => count($userModel->findAll()),
            'zones'       => $db->table('zones')->get()->getResultArray(),
        ];
        return view('admin/dashboard', $data);
    }

    public function schedule()
    {
        $scheduleModel = new ScheduleModel();
        $db = \Config\Database::connect();
        $data = [
            'title'    => 'Manage Schedules',
            'schedule' => $scheduleModel->getFullSchedule(),
            'zones'    => $db->table('zones')->get()->getResultArray(),
            'drivers'  => (new UserModel())->getDrivers(),
        ];
        return view('admin/schedule', $data);
    }

    public function map()
    {
        $db = \Config\Database::connect();
        $data = [
            'title' => 'Admin Map — TrashTrack',
            'zones' => $db->table('zones')->get()->getResultArray(),
        ];
        return view('admin/map', $data);
    }

    public function users()
    {
        $userModel = new UserModel();
        $data = [
            'title' => 'Manage Users',
            'users' => $userModel->findAll(),
        ];
        return view('admin/users', $data);
    }

    public function history()
    {
        $collectionModel = new CollectionModel();
        $data = [
            'title'   => 'Collection History',
            'history' => $collectionModel->getHistory(),
        ];
        return view('admin/history', $data);
    }

    public function routes()
    {
        $routeModel    = new RouteModel();
        $scheduleModel = new ScheduleModel();
        $userModel     = new UserModel();
        $db            = \Config\Database::connect();

        $routes = $db->table('routes r')
            ->select('r.*, s.day_of_week, z.name as zone_name, u.name as driver_name')
            ->join('schedules s', 's.id = r.schedule_id', 'left')
            ->join('zones z', 'z.id = s.zone_id', 'left')
            ->join('users u', 'u.id = r.driver_id', 'left')
            ->orderBy('r.date', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        $data = [
            'title'     => 'Manage Routes',
            'routes'    => $routes,
            'schedules' => $scheduleModel->getFullSchedule(),
            'drivers'   => $userModel->getDrivers(),
        ];
        return view('admin/routes', $data);
    }

    public function createUser()
    {
        $userModel = new UserModel();
        $data = [
            'name'          => $this->request->getPost('name'),
            'email'         => $this->request->getPost('email'),
            'password_hash' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'role'          => $this->request->getPost('role'),
            'address'       => $this->request->getPost('address') ?? '',
        ];
        $userModel->insert($data);
        return redirect()->to('/admin/users')->with('success', 'User created.');
    }

    public function deleteUser(int $id)
    {
        $userModel = new UserModel();
        $userModel->delete($id);
        return redirect()->to('/admin/users')->with('success', 'User deleted.');
    }
}
