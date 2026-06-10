<?php

namespace App\Controllers;

use App\Models\RouteModel;
use CodeIgniter\Controller;

class DriverController extends Controller
{
    public function index()
    {
        return redirect()->to('/driver/map');
    }

    public function map()
    {
        $routeModel = new RouteModel();
        $todayRoute = $routeModel->getTodayRoute();

        $data = [
            'title'      => 'Driver — TrashTrack',
            'user_id'    => session()->get('user_id'),
            'user_name'  => session()->get('name'),
            'today_route' => $todayRoute,
        ];
        return view('driver/map', $data);
    }
}
