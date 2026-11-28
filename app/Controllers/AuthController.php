<?php

namespace App\Controllers;

class AuthController extends BaseController
{
    public function login()
    {
        if ($this->session->get('user_type') === 'student' && !empty($this->session->get('student_id'))) {
            return redirect()->to(site_url('student'));
        }
        if (!empty($this->session->get('admin_id')) || !empty($this->session->get('user_id'))) {
            return redirect()->to(site_url('/'));
        }

        $error = ($this->request->getGet('error') === 'inactive')
            ? 'Your session ended because your account is inactive or unavailable.'
            : '';

        return view('auth/login', [
            'pageTitle' => 'Sign In',
            'error' => $error,
            'identifier' => '',
        ]);
    }

    public function attemptLogin()
    {
        $identifier = trim((string)$this->request->getPost('email'));
        $password = (string)$this->request->getPost('password');

        if ($identifier === '' || $password === '') {
            return view('auth/login', [
                'pageTitle' => 'Sign In',
                'error' => 'Email/admission number and password are required.',
                'identifier' => $identifier,
            ]);
        }

        // 1. Check Super Admin (tbl_admin)
        $admin = $this->db->table('tbl_admin')->where('email', $identifier)->limit(1)->get()->getRowArray();
        if ($admin && password_verify($password, (string)$admin['password'])) {
            $this->session->regenerate(true);
            $this->session->set([
                'admin_id' => (int)$admin['id'],
                'user_id' => (int)$admin['id'],
                'user_type' => 'admin',
                'is_super_admin' => true,
                'admin_name' => $admin['fullname'],
                'admin_email' => $admin['email'],
                'role_id' => null,
                'role_name' => 'Super Administrator',
            ]);
            return redirect()->to(site_url('/'));
        }

        // 2. Check ERP Staff User (tbl_users)
        $user = $this->db->table('tbl_users u')
            ->select('u.*, r.role_name')
            ->join('tbl_roles r', 'u.role_id = r.id', 'left')
            ->where('u.email', $identifier)
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($user && password_verify($password, (string)$user['password'])) {
            if ((int)$user['status'] !== 1) {
                return view('auth/login', [
                    'pageTitle' => 'Sign In',
                    'error' => 'Your account is inactive. Please contact an administrator.',
                    'identifier' => $identifier,
                ]);
            }
            $this->session->regenerate(true);
            $this->session->remove(['admin_id', 'student_id']);
            $this->session->set([
                'user_id' => (int)$user['id'],
                'user_type' => 'user',
                'is_super_admin' => false,
                'admin_name' => $user['name'],
                'admin_email' => $user['email'],
                'role_id' => $user['role_id'] !== null ? (int)$user['role_id'] : null,
                'role_name' => $user['role_name'] ?? 'No Role',
            ]);
            return redirect()->to(site_url('/'));
        }

        // 3. Check Student Portal Account (tbl_students by email or admission_no)
        $stu = $this->db->table('tbl_students')
            ->groupStart()
                ->where('email', $identifier)
                ->orWhere('admission_no', $identifier)
            ->groupEnd()
            ->where('portal_enabled', 1)
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($stu && !empty($stu['portal_password']) && password_verify($password, (string)$stu['portal_password'])) {
            if ($stu['status'] !== 'Active') {
                return view('auth/login', [
                    'pageTitle' => 'Sign In',
                    'error' => "Your student account is currently {$stu['status']}. Please contact Administration.",
                    'identifier' => $identifier,
                ]);
            }
            $this->session->regenerate(true);
            $this->session->remove('admin_id');
            $this->session->set([
                'user_type' => 'student',
                'student_id' => (int)$stu['id'],
                'user_id' => (int)$stu['id'],
                'is_super_admin' => false,
                'admin_name' => $stu['fullname'],
                'admin_email' => $stu['email'],
                'role_id' => null,
                'role_name' => 'Student (' . $stu['admission_no'] . ')',
            ]);
            $this->db->table('tbl_students')->where('id', (int)$stu['id'])->update(['last_portal_login' => date('Y-m-d H:i:s')]);
            return redirect()->to(site_url('student'));
        }

        return view('auth/login', [
            'pageTitle' => 'Sign In',
            'error' => 'Invalid email/admission number or password!',
            'identifier' => $identifier,
        ]);
    }

    public function logout()
    {
        $this->session->destroy();
        return redirect()->to(site_url('login'));
    }

    public function setupAdmin()
    {
        $totalAdmins = (int)$this->db->table('tbl_admin')->countAllResults();
        $msg = '';
        $msgType = '';

        if ($this->request->getMethod() === 'POST') {
            if ($totalAdmins > 0) {
                $msg = 'An admin account already exists. Registration is closed.';
                $msgType = 'error';
            } else {
                $fullname = trim((string)$this->request->getPost('fullname'));
                $email = trim((string)$this->request->getPost('email'));
                $password = (string)$this->request->getPost('password');
                $confirm = (string)$this->request->getPost('confirm_password');

                if ($fullname === '' || $email === '' || $password === '') {
                    $msg = 'All fields are required!';
                    $msgType = 'error';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $msg = 'Please enter a valid email address!';
                    $msgType = 'error';
                } elseif (strlen($password) < 8) {
                    $msg = 'Password must be at least 8 characters!';
                    $msgType = 'error';
                } elseif ($password !== $confirm) {
                    $msg = 'Passwords do not match!';
                    $msgType = 'error';
                } else {
                    $this->db->table('tbl_admin')->insert([
                        'fullname' => $fullname,
                        'email' => $email,
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                    ]);
                    $msg = 'Admin registered successfully! You can now login.';
                    $msgType = 'success';
                    $totalAdmins = 1;
                }
            }
        }

        return view('auth/setup_admin', [
            'pageTitle' => 'Admin Setup',
            'totalAdmins' => $totalAdmins,
            'message' => $msg,
            'messageType' => $msgType,
        ]);
    }
}
