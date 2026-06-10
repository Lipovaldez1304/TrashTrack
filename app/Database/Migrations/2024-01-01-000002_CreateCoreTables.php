<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCoreTables extends Migration
{
    public function up()
    {
        // ── zones ──────────────────────────────────────────────────────────────
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'description' => ['type' => 'TEXT', 'null' => true, 'default' => null],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('zones');

        // ── schedules ──────────────────────────────────────────────────────────
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'zone_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'day_of_week'     => ['type' => 'ENUM', 'constraint' => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday']],
            'collection_time' => ['type' => 'TIME', 'null' => true, 'default' => null],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('schedules');

        // ── routes ─────────────────────────────────────────────────────────────
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'schedule_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'default' => null],
            'date'        => ['type' => 'DATE'],
            'status'      => ['type' => 'ENUM', 'constraint' => ['pending','in-progress','completed'], 'default' => 'pending'],
            'driver_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'default' => null],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('routes');

        // ── bin_locations ──────────────────────────────────────────────────────
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'zone_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'lat'        => ['type' => 'DECIMAL', 'constraint' => '10,8'],
            'lng'        => ['type' => 'DECIMAL', 'constraint' => '11,8'],
            'label'      => ['type' => 'VARCHAR', 'constraint' => 200],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('bin_locations');

        // ── collections ────────────────────────────────────────────────────────
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'route_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bin_location_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'collected_at'    => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'driver_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'default' => null],
            'status'          => ['type' => 'ENUM', 'constraint' => ['pending','collected'], 'default' => 'pending'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('collections');

        // ── truck_positions ────────────────────────────────────────────────────
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'driver_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'route_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'lat'         => ['type' => 'DECIMAL', 'constraint' => '10,8'],
            'lng'         => ['type' => 'DECIMAL', 'constraint' => '11,8'],
            'recorded_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['route_id', 'recorded_at']); // index for fast queries
        $this->forge->createTable('truck_positions');

        // ── route_path ─────────────────────────────────────────────────────────
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'route_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'path_points' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('route_path');
    }

    public function down()
    {
        $this->forge->dropTable('route_path');
        $this->forge->dropTable('truck_positions');
        $this->forge->dropTable('collections');
        $this->forge->dropTable('bin_locations');
        $this->forge->dropTable('routes');
        $this->forge->dropTable('schedules');
        $this->forge->dropTable('zones');
    }
}
