<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRouteLocationNames extends Migration
{
    public function up()

    {
        // Add location name fields to routes table (coordinates already exist)cqwcqxw
        $this->forge->addColumn('routes', [
            'start_location' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'default' => null,
                'after' => 'end_lng'
            ],
            'end_location' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'default' => null,
                'after' => 'start_location'
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('routes', ['start_location', 'end_location']);
    }
}
