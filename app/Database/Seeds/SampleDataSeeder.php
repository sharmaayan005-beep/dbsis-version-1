<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call('RbacSeeder');

        $this->db->query(
            "INSERT IGNORE INTO tbl_academic_terms (term_code, academic_year, term_type, is_current) VALUES ('2026-27-ODD', '2026-27', 'Odd', 1)"
        );

        $this->db->query(
            "INSERT IGNORE INTO tbl_department (department_code, departmentname, description, location, status) VALUES ('DEPT-001', 'Computer Science & Applications', 'Department of Computer Science', 'Academic Block A', 'Active')"
        );
        $dept = $this->db->table('tbl_department')->where('department_code', 'DEPT-001')->get()->getRowArray();
        if (!$dept) {
            return;
        }
        $deptId = (int)$dept['id'];

        $this->db->query(
            "INSERT IGNORE INTO tbl_course (course_code, coursename, description, duration, total_semesters, fee, status, departmentid) VALUES ('CRS-001', 'BCA', 'Bachelor of Computer Applications', '3 Years', 6, 90000.00, 'Active', ?)",
            [$deptId]
        );
        $course = $this->db->table('tbl_course')->where('course_code', 'CRS-001')->get()->getRowArray();
        if (!$course) {
            return;
        }
        $courseId = (int)$course['id'];

        $this->db->query(
            "INSERT IGNORE INTO tbl_subjects (subject_code, subject_name, course_id, semester, credits, subject_type, max_marks, pass_marks, status) VALUES ('BCA101', 'Programming in C', ?, 1, 4.0, 'Theory', 100, 40, 'Active')",
            [$courseId]
        );

        $this->db->query(
            "INSERT IGNORE INTO tbl_students (admission_no, roll_no, fullname, email, department_id, course_id, current_semester, admission_date, status, portal_enabled, portal_password)
             VALUES ('DBSIS-2026-0001', 'BCA2026-01', 'Sample Student', 'student.sample@dbsis.local', ?, ?, 1, CURDATE(), 'Active', 1, ?)",
            [$deptId, $courseId, password_hash('Student@123', PASSWORD_DEFAULT)]
        );
    }
}
