<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAttendanceAndExamTables extends Migration
{
    public function up(): void
    {
        $attrs = ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

        // tbl_attendance_sessions
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'attendance_date'   => ['type' => 'DATE'],
            'course_id'         => ['type' => 'INT', 'unsigned' => true],
            'semester'          => ['type' => 'TINYINT', 'unsigned' => true],
            'subject_id'        => ['type' => 'INT', 'unsigned' => true],
            'faculty_id'        => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'topic'             => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'marked_by_user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['attendance_date', 'subject_id']);
        $this->forge->createTable('tbl_attendance_sessions', true, $attrs);

        // tbl_attendance_records
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'session_id' => ['type' => 'INT', 'unsigned' => true],
            'student_id' => ['type' => 'INT', 'unsigned' => true],
            'status'     => ['type' => 'ENUM', 'constraint' => ['Present', 'Absent', 'Late', 'Excused'], 'default' => 'Present'],
            'remarks'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['session_id', 'student_id']);
        $this->forge->createTable('tbl_attendance_records', true, $attrs);

        // tbl_exams
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'exam_name'     => ['type' => 'VARCHAR', 'constraint' => 150],
            'exam_type'     => ['type' => 'ENUM', 'constraint' => ['Internal', 'Midterm', 'Final', 'Practical'], 'default' => 'Final'],
            'course_id'     => ['type' => 'INT', 'unsigned' => true],
            'semester'      => ['type' => 'TINYINT', 'unsigned' => true],
            'academic_year' => ['type' => 'VARCHAR', 'constraint' => 20],
            'start_date'    => ['type' => 'DATE'],
            'end_date'      => ['type' => 'DATE'],
            'status'        => ['type' => 'ENUM', 'constraint' => ['Scheduled', 'Ongoing', 'Completed', 'Published'], 'default' => 'Scheduled'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['course_id', 'semester']);
        $this->forge->createTable('tbl_exams', true, $attrs);

        // tbl_exam_schedules
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'exam_id'    => ['type' => 'INT', 'unsigned' => true],
            'subject_id' => ['type' => 'INT', 'unsigned' => true],
            'exam_date'  => ['type' => 'DATE'],
            'start_time' => ['type' => 'TIME'],
            'end_time'   => ['type' => 'TIME'],
            'room_no'    => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'max_marks'  => ['type' => 'INT', 'unsigned' => true, 'default' => 100],
            'pass_marks' => ['type' => 'INT', 'unsigned' => true, 'default' => 40],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['exam_id', 'subject_id']);
        $this->forge->createTable('tbl_exam_schedules', true, $attrs);

        // tbl_exam_results
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'exam_id'        => ['type' => 'INT', 'unsigned' => true],
            'subject_id'     => ['type' => 'INT', 'unsigned' => true],
            'student_id'     => ['type' => 'INT', 'unsigned' => true],
            'marks_obtained' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => '0.00'],
            'is_absent'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'grade'          => ['type' => 'VARCHAR', 'constraint' => 5],
            'result_status'  => ['type' => 'ENUM', 'constraint' => ['Pass', 'Fail', 'Absent']],
            'remarks'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['exam_id', 'subject_id', 'student_id']);
        $this->forge->createTable('tbl_exam_results', true, $attrs);

        // tbl_exam_forms
        $this->forge->addField([
            'id'                      => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'exam_id'                 => ['type' => 'INT', 'unsigned' => true],
            'student_id'              => ['type' => 'INT', 'unsigned' => true],
            'form_no'                 => ['type' => 'VARCHAR', 'constraint' => 40],
            'fee_cleared_snapshot'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'attendance_pct_snapshot' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'status'                  => ['type' => 'ENUM', 'constraint' => ['Submitted', 'Approved', 'Rejected'], 'default' => 'Submitted'],
            'remarks'                 => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'submitted_at'            => ['type' => 'DATETIME', 'null' => true],
            'reviewed_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('form_no');
        $this->forge->addUniqueKey(['exam_id', 'student_id']);
        $this->forge->createTable('tbl_exam_forms', true, $attrs);

        // tbl_online_tests
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'title'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'course_id'        => ['type' => 'INT', 'unsigned' => true],
            'semester'         => ['type' => 'TINYINT', 'unsigned' => true],
            'subject_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'description'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'duration_minutes' => ['type' => 'INT', 'unsigned' => true, 'default' => 30],
            'total_marks'      => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => '0.00'],
            'pass_marks'       => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => '0.00'],
            'status'           => ['type' => 'ENUM', 'constraint' => ['Draft', 'Published', 'Closed'], 'default' => 'Published'],
            'created_by_name'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['course_id', 'semester', 'status']);
        $this->forge->createTable('tbl_online_tests', true, $attrs);

        // tbl_online_test_questions
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'test_id'        => ['type' => 'INT', 'unsigned' => true],
            'question_text'  => ['type' => 'TEXT'],
            'option_a'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'option_b'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'option_c'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'option_d'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'correct_option' => ['type' => 'ENUM', 'constraint' => ['A', 'B', 'C', 'D']],
            'marks'          => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '1.00'],
            'sort_order'     => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['test_id', 'sort_order']);
        $this->forge->createTable('tbl_online_test_questions', true, $attrs);

        // tbl_online_test_attempts
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'test_id'       => ['type' => 'INT', 'unsigned' => true],
            'student_id'    => ['type' => 'INT', 'unsigned' => true],
            'answers_json'  => ['type' => 'TEXT', 'null' => true],
            'score'         => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => '0.00'],
            'max_score'     => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => '0.00'],
            'percentage'    => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
            'result_status' => ['type' => 'ENUM', 'constraint' => ['InProgress', 'Pass', 'Fail'], 'default' => 'InProgress'],
            'started_at'    => ['type' => 'DATETIME', 'null' => true],
            'submitted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['test_id', 'student_id']);
        $this->forge->createTable('tbl_online_test_attempts', true, $attrs);
    }

    public function down(): void
    {
        $this->forge->dropTable('tbl_online_test_attempts', true);
        $this->forge->dropTable('tbl_online_test_questions', true);
        $this->forge->dropTable('tbl_online_tests', true);
        $this->forge->dropTable('tbl_exam_forms', true);
        $this->forge->dropTable('tbl_exam_results', true);
        $this->forge->dropTable('tbl_exam_schedules', true);
        $this->forge->dropTable('tbl_exams', true);
        $this->forge->dropTable('tbl_attendance_records', true);
        $this->forge->dropTable('tbl_attendance_sessions', true);
    }
}
