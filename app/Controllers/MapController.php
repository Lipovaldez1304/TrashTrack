<?php

namespace App\Controllers;

use App\Models\ScheduleModel;
use CodeIgniter\Controller;

class MapController extends Controller
{
    public function resident()
    {
        $scheduleModel = new ScheduleModel();
        $data = [
            'title'         => 'TrashTrack — Live Map',
            'user_id'       => session()->get('user_id') ?? null,
            'user_role'     => session()->get('role') ?? 'guest',
            'logged_in'     => session()->get('logged_in') ?? false,
            'today_schedule' => $scheduleModel->getTodaySchedule(),
        ];
        return view('resident/map', $data);
    }

    public function schedule()
    {
        $scheduleModel = new ScheduleModel();
        $data = [
            'title'    => 'Collection Schedule',
            'schedule' => $scheduleModel->getFullSchedule(),
        ];
        return view('resident/schedule', $data);
    }
}
