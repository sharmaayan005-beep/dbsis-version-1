<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAcademicTables extends Migration
{
    public function up(): void
    {
        $attrs = ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

        // tbl_department
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'department_code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'departmentname'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'description'     => ['type' => 'TEXT', 'null' => true],
            'location'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'hod_faculty_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'status'          => ['type' => 'ENUM', 'constraint' => ['Active', 'Inactive'], 'default' => 'Active'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('department_code');
        $this->forge->createTable('tbl_department', true, $attrs);

        // tbl_course
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'course_code'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'coursename'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'description'     => ['type' => 'TEXT', 'null' => true],
            'duration'        => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'total_semesters' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 6],
            'fee'             => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'status'          => ['type' => 'ENUM', 'constraint' => ['Active', 'Inactive'], 'default' => 'Active'],
            'departmentid'    => ['type' => 'INT', 'unsigned' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('course_code');
        $this->forge->addKey('departmentid');
        $this->forge->createTable('tbl_course', true, $attrs);

        // tbl_faculty
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'employee_code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'fullname'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'phone'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'qualification' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'designation'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'joining_date'  => ['type' => 'DATE', 'null' => true],
            'departmentid'  => ['type' => 'INT', 'unsigned' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['Active', 'Inactive'], 'default' => 'Active'],
            'user_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('employee_code');
        $this->forge->addUniqueKey('email');
        $this->forge->addKey('departmentid');
        $this->forge->addKey('user_id');
        $this->forge->createTable('tbl_faculty', true, $attrs);

        // tbl_faculty_courses
        $this->forge->addField([
            'faculty_id' => ['type' => 'INT', 'unsigned' => true],
            'course_id'  => ['type' => 'INT', 'unsigned' => true],
        ]);
        $this->forge->addKey(['faculty_id', 'course_id'], true);
        $this->forge->createTable('tbl_faculty_courses', true, $attrs);

        // tbl_academic_terms
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'term_code'     => ['type' => 'VARCHAR', 'constraint' => 40],
            'academic_year' => ['type' => 'VARCHAR', 'constraint' => 20],
            'term_type'     => ['type' => 'ENUM', 'constraint' => ['Odd', 'Even', 'Summer'], 'default' => 'Odd'],
            'is_current'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('term_code');
        $this->forge->createTable('tbl_academic_terms', true, $attrs);

        // tbl_students
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'admission_no'      => ['type' => 'VARCHAR', 'constraint' => 40],
            'roll_no'           => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'fullname'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'email'             => ['type' => 'VARCHAR', 'constraint' => 150],
            'phone'             => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'gender'            => ['type' => 'ENUM', 'constraint' => ['Male', 'Female', 'Other'], 'null' => true],
            'dob'               => ['type' => 'DATE', 'null' => true],
            'address'           => ['type' => 'TEXT', 'null' => true],
            'guardian_name'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'guardian_phone'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'department_id'     => ['type' => 'INT', 'unsigned' => true],
            'course_id'         => ['type' => 'INT', 'unsigned' => true],
            'current_semester'  => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 1],
            'admission_date'    => ['type' => 'DATE'],
            'status'            => ['type' => 'ENUM', 'constraint' => ['Active', 'Inactive', 'Graduated', 'Suspended'], 'default' => 'Active'],
            'portal_enabled'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'portal_password'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'last_portal_login' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('admission_no');
        $this->forge->addUniqueKey('email');
        $this->forge->addKey(['course_id', 'current_semester', 'status']);
        $this->forge->createTable('tbl_students', true, $attrs);

        // tbl_student_semesters
        $this->forge->addField([
            'id'                      => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'student_id'              => ['type' => 'INT', 'unsigned' => true],
            'course_id'               => ['type' => 'INT', 'unsigned' => true],
            'semester'                => ['type' => 'TINYINT', 'unsigned' => true],
            'term_id'                 => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'academic_year'           => ['type' => 'VARCHAR', 'constraint' => 20],
            'roll_no_snapshot'        => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'enrollment_status'       => ['type' => 'ENUM', 'constraint' => ['Active', 'Promoted', 'Detained', 'Completed', 'Dropped'], 'default' => 'Active'],
            'attendance_pct_snapshot' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'sgpa'                    => ['type' => 'DECIMAL', 'constraint' => '4,2', 'null' => true],
            'started_at'              => ['type' => 'DATE', 'null' => true],
            'completed_at'            => ['type' => 'DATE', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['student_id', 'course_id', 'semester', 'academic_year']);
        $this->forge->createTable('tbl_student_semesters', true, $attrs);

        // tbl_subjects
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'subject_code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'subject_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'course_id'    => ['type' => 'INT', 'unsigned' => true],
            'semester'     => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 1],
            'credits'      => ['type' => 'DECIMAL', 'constraint' => '4,1', 'default' => '4.0'],
            'subject_type' => ['type' => 'ENUM', 'constraint' => ['Theory', 'Practical', 'Elective'], 'default' => 'Theory'],
            'faculty_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'max_marks'    => ['type' => 'INT', 'unsigned' => true, 'default' => 100],
            'pass_marks'   => ['type' => 'INT', 'unsigned' => true, 'default' => 40],
            'status'       => ['type' => 'ENUM', 'constraint' => ['Active', 'Inactive'], 'default' => 'Active'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('subject_code');
        $this->forge->addKey(['course_id', 'semester']);
        $this->forge->createTable('tbl_subjects', true, $attrs);

        // tbl_timetable
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'course_id'   => ['type' => 'INT', 'unsigned' => true],
            'semester'    => ['type' => 'TINYINT', 'unsigned' => true],
            'subject_id'  => ['type' => 'INT', 'unsigned' => true],
            'faculty_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'day_of_week' => ['type' => 'ENUM', 'constraint' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']],
            'start_time'  => ['type' => 'TIME'],
            'end_time'    => ['type' => 'TIME'],
            'room_no'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'status'      => ['type' => 'ENUM', 'constraint' => ['Active', 'Inactive'], 'default' => 'Active'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['course_id', 'semester', 'day_of_week']);
        $this->forge->createTable('tbl_timetable', true, $attrs);
    }

    public function down(): void
    {
        $this->forge->dropTable('tbl_timetable', true);
        $this->forge->dropTable('tbl_subjects', true);
        $this->forge->dropTable('tbl_student_semesters', true);
        $this->forge->dropTable('tbl_students', true);
        $this->forge->dropTable('tbl_academic_terms', true);
        $this->forge->dropTable('tbl_faculty_courses', true);
        $this->forge->dropTable('tbl_faculty', true);
        $this->forge->dropTable('tbl_course', true);
        $this->forge->dropTable('tbl_department', true);
    }
}
