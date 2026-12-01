<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFinanceLibraryNoticeTables extends Migration
{
    public function up(): void
    {
        $attrs = ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

        // tbl_fee_structures
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'course_id'     => ['type' => 'INT', 'unsigned' => true],
            'semester'      => ['type' => 'TINYINT', 'unsigned' => true],
            'academic_year' => ['type' => 'VARCHAR', 'constraint' => 20],
            'fee_title'     => ['type' => 'VARCHAR', 'constraint' => 150],
            'amount'        => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'due_date'      => ['type' => 'DATE', 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['Active', 'Inactive'], 'default' => 'Active'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['course_id', 'semester', 'academic_year', 'fee_title']);
        $this->forge->createTable('tbl_fee_structures', true, $attrs);

        // tbl_student_fees
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'invoice_no'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'student_id'       => ['type' => 'INT', 'unsigned' => true],
            'fee_structure_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'course_id'        => ['type' => 'INT', 'unsigned' => true],
            'semester'         => ['type' => 'TINYINT', 'unsigned' => true],
            'academic_year'    => ['type' => 'VARCHAR', 'constraint' => 20],
            'fee_title'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'base_amount'      => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'discount_amount'  => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'fine_amount'      => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'net_amount'       => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'paid_amount'      => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'due_date'         => ['type' => 'DATE', 'null' => true],
            'status'           => ['type' => 'ENUM', 'constraint' => ['Pending', 'Partial', 'Paid', 'Waived', 'Cancelled'], 'default' => 'Pending'],
            'remarks'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('invoice_no');
        $this->forge->addKey(['student_id', 'status', 'semester']);
        $this->forge->createTable('tbl_student_fees', true, $attrs);

        // tbl_fee_payments
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'receipt_no'          => ['type' => 'VARCHAR', 'constraint' => 40],
            'student_fee_id'      => ['type' => 'INT', 'unsigned' => true],
            'student_id'          => ['type' => 'INT', 'unsigned' => true],
            'amount_paid'         => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'payment_method'      => ['type' => 'ENUM', 'constraint' => ['Cash', 'UPI', 'Card', 'Bank Transfer', 'Cheque']],
            'transaction_ref'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'payment_date'        => ['type' => 'DATE'],
            'received_by_user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'received_by_name'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'notes'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('receipt_no');
        $this->forge->addKey(['student_id', 'payment_date']);
        $this->forge->createTable('tbl_fee_payments', true, $attrs);

        // tbl_library_books
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'accession_code'   => ['type' => 'VARCHAR', 'constraint' => 40],
            'isbn'             => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'title'            => ['type' => 'VARCHAR', 'constraint' => 200],
            'author'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'publisher'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'category'         => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'General'],
            'shelf_location'   => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'total_copies'     => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'available_copies' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'status'           => ['type' => 'ENUM', 'constraint' => ['Active', 'Archived'], 'default' => 'Active'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('accession_code');
        $this->forge->createTable('tbl_library_books', true, $attrs);

        // tbl_library_issues
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'issue_no'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'book_id'        => ['type' => 'INT', 'unsigned' => true],
            'borrower_type'  => ['type' => 'ENUM', 'constraint' => ['Student', 'Faculty']],
            'student_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'faculty_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'issue_date'     => ['type' => 'DATE'],
            'due_date'       => ['type' => 'DATE'],
            'return_date'    => ['type' => 'DATE', 'null' => true],
            'fine_amount'    => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => '0.00'],
            'fine_paid'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status'         => ['type' => 'ENUM', 'constraint' => ['Issued', 'Returned', 'Lost'], 'default' => 'Issued'],
            'issued_by_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'remarks'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('issue_no');
        $this->forge->addKey(['book_id', 'status']);
        $this->forge->createTable('tbl_library_issues', true, $attrs);

        // tbl_notices
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'notice_code'     => ['type' => 'VARCHAR', 'constraint' => 40],
            'title'           => ['type' => 'VARCHAR', 'constraint' => 200],
            'content'         => ['type' => 'TEXT'],
            'category'        => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'General'],
            'priority'        => ['type' => 'ENUM', 'constraint' => ['Normal', 'Important', 'Urgent'], 'default' => 'Normal'],
            'target_audience' => ['type' => 'ENUM', 'constraint' => ['All', 'Students', 'Faculty', 'Department'], 'default' => 'All'],
            'department_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'publish_date'    => ['type' => 'DATE'],
            'expiry_date'     => ['type' => 'DATE', 'null' => true],
            'is_pinned'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status'          => ['type' => 'ENUM', 'constraint' => ['Draft', 'Published', 'Archived'], 'default' => 'Published'],
            'posted_by_name'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('notice_code');
        $this->forge->addKey(['status', 'publish_date']);
        $this->forge->createTable('tbl_notices', true, $attrs);

        // tbl_notifications
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'category'        => ['type' => 'ENUM', 'constraint' => ['Notice', 'Library', 'Fees', 'Academic', 'System'], 'default' => 'System'],
            'title'           => ['type' => 'VARCHAR', 'constraint' => 180],
            'message'         => ['type' => 'VARCHAR', 'constraint' => 500],
            'link_url'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'target_type'     => ['type' => 'ENUM', 'constraint' => ['All', 'Admins', 'Role', 'User', 'Admin', 'Student'], 'default' => 'All'],
            'target_role_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'target_user_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'dedupe_key'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'created_by_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('dedupe_key');
        $this->forge->createTable('tbl_notifications', true, $attrs);

        // tbl_notification_reads
        $this->forge->addField([
            'notification_id' => ['type' => 'INT', 'unsigned' => true],
            'actor_type'      => ['type' => 'ENUM', 'constraint' => ['admin', 'user', 'student']],
            'actor_id'        => ['type' => 'INT', 'unsigned' => true],
            'read_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey(['notification_id', 'actor_type', 'actor_id'], true);
        $this->forge->createTable('tbl_notification_reads', true, $attrs);
    }

    public function down(): void
    {
        $this->forge->dropTable('tbl_notification_reads', true);
        $this->forge->dropTable('tbl_notifications', true);
        $this->forge->dropTable('tbl_notices', true);
        $this->forge->dropTable('tbl_library_issues', true);
        $this->forge->dropTable('tbl_library_books', true);
        $this->forge->dropTable('tbl_fee_payments', true);
        $this->forge->dropTable('tbl_student_fees', true);
        $this->forge->dropTable('tbl_fee_structures', true);
    }
}
