<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (empty($session->get('admin_id')) && empty($session->get('user_id')) && empty($session->get('student_id'))) {
            return redirect()->to(site_url('login'));
        }

        $db = Database::connect();
        $userType = $session->get('user_type') ?? '';

        if ($userType === 'student' && !empty($session->get('student_id'))) {
            $stu = $db->table('tbl_students')
                ->select('id, admission_no, roll_no, fullname, email, department_id, course_id, current_semester, status, portal_enabled')
                ->where('id', (int)$session->get('student_id'))
                ->limit(1)
                ->get()
                ->getRowArray();

            if (!$stu || $stu['status'] !== 'Active' || (int)$stu['portal_enabled'] !== 1) {
                $session->destroy();
                return redirect()->to(site_url('login?error=inactive'));
            }

            $session->set([
                'admin_name' => $stu['fullname'],
                'admin_email' => $stu['email'],
                'role_id' => null,
                'role_name' => 'Student (' . $stu['admission_no'] . ')',
                'student_course_id' => (int)$stu['course_id'],
                'student_semester' => (int)$stu['current_semester'],
                'student_dept_id' => (int)$stu['department_id'],
                'student_admission_no' => $stu['admission_no'],
            ]);
        } elseif ($userType === 'user' && !empty($session->get('user_id'))) {
            $user = $db->table('tbl_users u')
                ->select('u.id, u.name, u.email, u.role_id, u.status, r.role_name')
                ->join('tbl_roles r', 'u.role_id = r.id', 'left')
                ->where('u.id', (int)$session->get('user_id'))
                ->limit(1)
                ->get()
                ->getRowArray();

            if (!$user || (int)$user['status'] !== 1) {
                $session->destroy();
                return redirect()->to(site_url('login?error=inactive'));
            }

            $session->set([
                'admin_name' => $user['name'],
                'admin_email' => $user['email'],
                'role_id' => $user['role_id'] !== null ? (int)$user['role_id'] : null,
                'role_name' => $user['role_name'] ?? 'No Role',
            ]);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
