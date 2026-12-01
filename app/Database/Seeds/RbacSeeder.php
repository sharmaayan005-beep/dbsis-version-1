<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['dashboard.view', 'View full ERP dashboard analytics', 'Dashboard'],
            ['users.manage', 'Manage ERP staff accounts', 'Access Control'],
            ['roles.manage', 'Manage RBAC roles', 'Access Control'],
            ['permissions.manage', 'Assign permissions to roles', 'Access Control'],
            ['department.view', 'View academic departments', 'Academics'],
            ['department.create', 'Create departments', 'Academics'],
            ['department.edit', 'Edit departments & HOD', 'Academics'],
            ['department.delete', 'Delete departments', 'Academics'],
            ['course.view', 'View degree courses', 'Academics'],
            ['course.create', 'Create courses', 'Academics'],
            ['course.edit', 'Edit courses & sync fees', 'Academics'],
            ['course.delete', 'Delete courses', 'Academics'],
            ['faculty.view', 'View faculty directory', 'Academics'],
            ['faculty.create', 'Register faculty members', 'Academics'],
            ['faculty.edit', 'Edit faculty & subjects', 'Academics'],
            ['faculty.delete', 'Delete faculty records', 'Academics'],
            ['student.view', 'View student directory & profiles', 'Students'],
            ['student.create', 'Admit new students', 'Students'],
            ['student.edit', 'Edit student records & portal', 'Students'],
            ['student.delete', 'Delete student records', 'Students'],
            ['subject.view', 'View subjects', 'Academics'],
            ['subject.manage', 'Create, edit & assign subjects', 'Academics'],
            ['timetable.view', 'View class timetables', 'Schedule'],
            ['timetable.manage', 'Manage timetable slots', 'Schedule'],
            ['attendance.view', 'View attendance registers & reports', 'Attendance'],
            ['attendance.manage', 'Mark & edit class attendance', 'Attendance'],
            ['exam.view', 'View exams, results & forms', 'Examinations'],
            ['exam.manage', 'Manage exams, marks & online tests', 'Examinations'],
            ['fees.view', 'View fee structures, dues & receipts', 'Finance'],
            ['fees.manage', 'Assign fees & record payments', 'Finance'],
            ['library.view', 'View library catalog & circulation', 'Library'],
            ['library.manage', 'Manage books, issues & returns', 'Library'],
            ['notices.view', 'View campus notice board', 'Notices'],
            ['notices.manage', 'Publish & manage notices', 'Notices'],
            ['reports.view', 'View & export executive reports', 'Reports'],
        ];

        foreach ($permissions as [$name, $desc, $module]) {
            $this->db->query(
                'INSERT IGNORE INTO tbl_permissions (permission_name, description, module) VALUES (?, ?, ?)',
                [$name, $desc, $module]
            );
        }

        $roles = [
            'Principal / Dean' => array_column($permissions, 0),
            'Faculty' => [
                'department.view', 'course.view', 'student.view', 'subject.view',
                'timetable.view', 'attendance.view', 'attendance.manage',
                'exam.view', 'exam.manage', 'library.view', 'notices.view',
            ],
            'Accountant' => [
                'student.view', 'course.view', 'fees.view', 'fees.manage', 'reports.view', 'notices.view',
            ],
            'Librarian' => [
                'student.view', 'faculty.view', 'library.view', 'library.manage', 'notices.view',
            ],
        ];

        $permRows = $this->db->table('tbl_permissions')->get()->getResultArray();
        $permIdMap = [];
        foreach ($permRows as $pr) {
            $permIdMap[$pr['permission_name']] = (int)$pr['id'];
        }

        foreach ($roles as $roleName => $rolePerms) {
            $this->db->query(
                'INSERT IGNORE INTO tbl_roles (role_name, description, created_at) VALUES (?, ?, NOW())',
                [$roleName, "{$roleName} default ERP role"]
            );
            $role = $this->db->table('tbl_roles')->where('role_name', $roleName)->get()->getRowArray();
            if (!$role) {
                continue;
            }
            $rid = (int)$role['id'];
            foreach ($rolePerms as $pName) {
                if (isset($permIdMap[$pName])) {
                    $this->db->query(
                        'INSERT IGNORE INTO tbl_role_permissions (role_id, permission_id) VALUES (?, ?)',
                        [$rid, $permIdMap[$pName]]
                    );
                }
            }
        }
    }
}
