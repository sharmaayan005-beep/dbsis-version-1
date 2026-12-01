<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCoreRbacTables extends Migration
{
    public function up(): void
    {
        $attrs = ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

        // tbl_admin
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'fullname'   => ['type' => 'VARCHAR', 'constraint' => 150],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('tbl_admin', true, $attrs);

        // tbl_roles
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'role_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('role_name');
        $this->forge->createTable('tbl_roles', true, $attrs);

        // tbl_permissions
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'permission_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'description'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'module'          => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('permission_name');
        $this->forge->createTable('tbl_permissions', true, $attrs);

        // tbl_role_permissions
        $this->forge->addField([
            'role_id'       => ['type' => 'INT', 'unsigned' => true],
            'permission_id' => ['type' => 'INT', 'unsigned' => true],
        ]);
        $this->forge->addKey(['role_id', 'permission_id'], true);
        $this->forge->createTable('tbl_role_permissions', true, $attrs);

        // tbl_users
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'role_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'status'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addKey('role_id');
        $this->forge->createTable('tbl_users', true, $attrs);
    }

    public function down(): void
    {
        $this->forge->dropTable('tbl_users', true);
        $this->forge->dropTable('tbl_role_permissions', true);
        $this->forge->dropTable('tbl_permissions', true);
        $this->forge->dropTable('tbl_roles', true);
        $this->forge->dropTable('tbl_admin', true);
    }
}
