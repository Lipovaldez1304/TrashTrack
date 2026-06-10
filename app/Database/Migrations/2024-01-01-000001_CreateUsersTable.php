<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUsersTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'password_hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'role' => [
                'type'       => 'ENUM',
                'constraint' => ['admin', 'driver', 'resident'],
                'default'    => 'resident',
            ],
            'address' => [
                'type'    => 'TEXT',
                'null'    => true,
                'default' => null,
            ],
            'lat' => [
                'type'    => 'DECIMAL',
                'constraint' => '10,8',
                'null'    => true,
                'default' => null,
            ],
            'lng' => [
                'type'    => 'DECIMAL',
                'constraint' => '11,8',
                'null'    => true,
                'default' => null,
            ],
            'push_subscription' => [
                'type' => 'TEXT',
                'null' => true,
                'default' => null,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('users');
    }

    public function down()
    {
        $this->forge->dropTable('users');
    }
}
