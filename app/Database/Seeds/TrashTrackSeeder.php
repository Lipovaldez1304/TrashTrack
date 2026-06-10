<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TrashTrackSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();

        // ── Zones ──────────────────────────────────────────────────────────────
        $db->table('zones')->truncate();
        $db->table('zones')->insertBatch([
            ['id' => 1, 'name' => 'Zone A — Poblacion', 'description' => 'Main town center area including Rizal St, Mabini St, and plaza vicinity', 'created_at' => date('Y-m-d H:i:s')],
            ['id' => 2, 'name' => 'Zone B — Barangay Dagohoy', 'description' => 'Residential barangay north of the highway', 'created_at' => date('Y-m-d H:i:s')],
        ]);

        // ── Users ──────────────────────────────────────────────────────────────
        $db->table('users')->truncate();
        $db->table('users')->insertBatch([
            [
                'id'            => 1,
                'name'          => 'Admin User',
                'email'         => 'admin@trashtrack.local',
                'password_hash' => password_hash('admin123', PASSWORD_DEFAULT),
                'role'          => 'admin',
                'address'       => 'Municipal Hall, Poblacion',
                'lat'           => 7.3044,
                'lng'           => 125.6840,
                'created_at'    => date('Y-m-d H:i:s'),
            ],
            [
                'id'            => 2,
                'name'          => 'Juan dela Cruz (Driver)',
                'email'         => 'driver@trashtrack.local',
                'password_hash' => password_hash('driver123', PASSWORD_DEFAULT),
                'role'          => 'driver',
                'address'       => 'Garage, Zone A',
                'lat'           => 7.3050,
                'lng'           => 125.6845,
                'created_at'    => date('Y-m-d H:i:s'),
            ],
            [
                'id'            => 3,
                'name'          => 'Maria Santos (Resident)',
                'email'         => 'resident@trashtrack.local',
                'password_hash' => password_hash('resident123', PASSWORD_DEFAULT),
                'role'          => 'resident',
                'address'       => '123 Rizal Street, Poblacion',
                'lat'           => 7.3048,
                'lng'           => 125.6838,
                'created_at'    => date('Y-m-d H:i:s'),
            ],
        ]);

        // ── Bin Locations (10 bins across 2 zones) ────────────────────────────
        $db->table('bin_locations')->truncate();

        // Zone A bins (near Davao area coords as example)
        $binsA = [
            [1, 7.30440, 125.68400, 'Corner Rizal & Mabini St'],
            [1, 7.30480, 125.68430, 'In front of Municipal Hall'],
            [1, 7.30520, 125.68460, 'Plaza Park East Gate'],
            [1, 7.30560, 125.68490, 'Corner Aguinaldo & Quezon Blvd'],
            [1, 7.30600, 125.68520, 'Public Market Main Entrance'],
            [1, 7.30640, 125.68550, 'Near Health Center'],
        ];
        // Zone B bins
        $binsB = [
            [2, 7.30700, 125.68600, 'Dagohoy Barangay Hall'],
            [2, 7.30740, 125.68630, 'Corner Bonifacio & Dagohoy St'],
            [2, 7.30780, 125.68660, 'Sitio 2 — Near Basketball Court'],
            [2, 7.30820, 125.68690, 'End of Dagohoy Road'],
        ];

        $allBins = array_merge($binsA, $binsB);
        $binRows = [];
        foreach ($allBins as $b) {
            $binRows[] = [
                'zone_id'    => $b[0],
                'lat'        => $b[1],
                'lng'        => $b[2],
                'label'      => $b[3],
                'is_active'  => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];
        }
        $db->table('bin_locations')->insertBatch($binRows);

        // ── Schedules ─────────────────────────────────────────────────────────
        $db->table('schedules')->truncate();
        $days = ['Monday', 'Wednesday', 'Friday', 'Tuesday', 'Thursday', 'Saturday'];
        $zones = [1, 1, 1, 2, 2, 2];
        $schedRows = [];
        foreach ($days as $i => $day) {
            $schedRows[] = [
                'zone_id'         => $zones[$i],
                'day_of_week'     => $day,
                'collection_time' => '07:00:00',
                'is_active'       => 1,
                'created_at'      => date('Y-m-d H:i:s'),
            ];
        }
        $db->table('schedules')->insertBatch($schedRows);

        // ── Today's Route (for testing) ────────────────────────────────────────
        $db->table('routes')->truncate();
        $todaySchedule = $db->table('schedules')
            ->where('day_of_week', date('l'))
            ->get()->getRowArray();

        if ($todaySchedule) {
            $db->table('routes')->insert([
                'schedule_id' => $todaySchedule['id'],
                'date'        => date('Y-m-d'),
                'status'      => 'in-progress',
                'driver_id'   => 2,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);

            $routeId = $db->insertID();

            // Seed some initial truck positions to show movement history
            $startLat = 7.30440;
            $startLng = 125.68400;
            $posRows  = [];
            for ($i = 0; $i < 5; $i++) {
                $posRows[] = [
                    'driver_id'   => 2,
                    'route_id'    => $routeId,
                    'lat'         => $startLat + ($i * 0.00010),
                    'lng'         => $startLng + ($i * 0.00008),
                    'recorded_at' => date('Y-m-d H:i:s', time() - (300 - $i * 60)),
                ];
            }
            $db->table('truck_positions')->insertBatch($posRows);

            // Mark first 2 bins as collected for demo
            $bins = $db->table('bin_locations')
                ->where('zone_id', $todaySchedule['zone_id'])
                ->where('is_active', 1)
                ->limit(2)->get()->getResultArray();

            $collRows = [];
            foreach ($bins as $bin) {
                $collRows[] = [
                    'route_id'        => $routeId,
                    'bin_location_id' => $bin['id'],
                    'driver_id'       => 2,
                    'status'          => 'collected',
                    'collected_at'    => date('Y-m-d H:i:s', time() - 120),
                ];
            }
            if ($collRows) $db->table('collections')->insertBatch($collRows);
        }

        echo "✅ TrashTrack seed complete!\n";
        echo "   Admin:    admin@trashtrack.local    / admin123\n";
        echo "   Driver:   driver@trashtrack.local   / driver123\n";
        echo "   Resident: resident@trashtrack.local / resident123\n";
    }
}
