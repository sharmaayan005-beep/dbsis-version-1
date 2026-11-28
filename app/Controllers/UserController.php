<?php

namespace App\Controllers;

class UserController extends BaseController
{
    public function index()
    {
        $search = trim((string)$this->request->getGet('search'));
        $roleFilter = trim((string)$this->request->getGet('role_id'));
        $statusFilter = trim((string)$this->request->getGet('status'));

        $builder = $this->db->table('tbl_users u')
            ->select('u.*, r.role_name')
            ->join('tbl_roles r', 'u.role_id = r.id', 'left');

        if ($search !== '') {
            $builder->groupStart()->like('u.name', $search)->orLike('u.email', $search)->groupEnd();
        }
        if ($roleFilter !== '' && ctype_digit($roleFilter)) {
            $builder->where('u.role_id', (int)$roleFilter);
        }
        if ($statusFilter === '1' || $statusFilter === '0') {
            $builder->where('u.status', (int)$statusFilter);
        }

        $users = $builder->orderBy('u.id', 'DESC')->get()->getResultArray();
        $roles = $this->db->table('tbl_roles')->orderBy('role_name', 'ASC')->get()->getResultArray();

        $summary = $this->db->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status=1 THEN 1 ELSE 0 END) AS active_count FROM tbl_users")->getRowArray();

        return view('users/index', [
            'pageTitle' => 'Users',
            'pageSubtitle' => 'Manage ERP staff accounts, roles, and active states.',
            'pageActions' => '<a href="' . site_url('users/add') . '" class="erp-btn">' . erpIcon('user-plus', 15) . '<span>Add User</span></a>',
            'users' => $users,
            'roles' => $roles,
            'totalUsers' => (int)($summary['total'] ?? 0),
            'activeUsers' => (int)($summary['active_count'] ?? 0),
            'search' => $search,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function add()
    {
        $roles = $this->db->table('tbl_roles')->orderBy('role_name', 'ASC')->get()->getResultArray();
        $error = '';
        $form = ['name' => '', 'email' => '', 'role_id' => '', 'status' => '1'];

        if ($this->request->getMethod() === 'POST') {
            $form['name'] = trim((string)$this->request->getPost('name'));
            $form['email'] = trim((string)$this->request->getPost('email'));
            $form['role_id'] = trim((string)$this->request->getPost('role_id'));
            $form['status'] = trim((string)($this->request->getPost('status') ?? '1'));
            $password = (string)$this->request->getPost('password');

            if ($form['name'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Valid name and email address are required.';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters.';
            } elseif ($this->db->table('tbl_users')->where('email', $form['email'])->countAllResults() > 0) {
                $error = 'A user with this email already exists.';
            } else {
                $rid = ctype_digit($form['role_id']) ? (int)$form['role_id'] : null;
                $this->db->table('tbl_users')->insert([
                    'name' => $form['name'],
                    'email' => $form['email'],
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'role_id' => $rid,
                    'status' => $form['status'] === '0' ? 0 : 1,
                ]);
                $this->setFlash('success', "User '{$form['name']}' created.");
                return redirect()->to(site_url('users'));
            }
        }

        return view('users/form', [
            'pageTitle' => 'Add User',
            'pageSubtitle' => 'Create a new ERP staff account.',
            'isEdit' => false,
            'form' => $form,
            'roles' => $roles,
            'error' => $error,
        ]);
    }

    public function edit(int $id)
    {
        $user = $this->db->table('tbl_users')->where('id', $id)->get()->getRowArray();
        if (!$user) {
            $this->setFlash('error', 'User not found.');
            return redirect()->to(site_url('users'));
        }

        $roles = $this->db->table('tbl_roles')->orderBy('role_name', 'ASC')->get()->getResultArray();
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            $name = trim((string)$this->request->getPost('name'));
            $email = trim((string)$this->request->getPost('email'));
            $roleId = trim((string)$this->request->getPost('role_id'));
            $status = trim((string)($this->request->getPost('status') ?? '1')) === '0' ? 0 : 1;
            $password = (string)$this->request->getPost('password');

            $dup = $this->db->table('tbl_users')->where('email', $email)->where('id !=', $id)->countAllResults();
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Valid name and email are required.';
            } elseif ($dup > 0) {
                $error = 'Another user already uses this email.';
            } elseif ($password !== '' && strlen($password) < 6) {
                $error = 'New password must be at least 6 characters.';
            } else {
                $upd = [
                    'name' => $name,
                    'email' => $email,
                    'role_id' => ctype_digit($roleId) ? (int)$roleId : null,
                    'status' => $status,
                ];
                if ($password !== '') {
                    $upd['password'] = password_hash($password, PASSWORD_DEFAULT);
                }
                $this->db->table('tbl_users')->where('id', $id)->update($upd);
                $this->setFlash('success', "User '{$name}' updated.");
                return redirect()->to(site_url('users'));
            }
            $user['name'] = $name;
            $user['email'] = $email;
            $user['role_id'] = $roleId;
            $user['status'] = $status;
        }

        return view('users/form', [
            'pageTitle' => 'Edit User',
            'pageSubtitle' => 'Modify account details or reset password.',
            'isEdit' => true,
            'form' => $user,
            'roles' => $roles,
            'error' => $error,
        ]);
    }

    public function view(int $id)
    {
        $user = $this->db->table('tbl_users u')
            ->select('u.*, r.role_name')
            ->join('tbl_roles r', 'u.role_id = r.id', 'left')
            ->where('u.id', $id)
            ->get()
            ->getRowArray();

        if (!$user) {
            $this->setFlash('error', 'User not found.');
            return redirect()->to(site_url('users'));
        }

        $perms = !empty($user['role_id'])
            ? $this->db->table('tbl_role_permissions rp')
                ->select('p.permission_name, p.description')
                ->join('tbl_permissions p', 'rp.permission_id = p.id')
                ->where('rp.role_id', (int)$user['role_id'])
                ->orderBy('p.permission_name', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        return view('users/view', [
            'pageTitle' => $user['name'],
            'pageSubtitle' => 'User account profile & effective permissions.',
            'user' => $user,
            'perms' => $perms,
        ]);
    }

    public function toggleStatus()
    {
        $id = (int)$this->request->getPost('id');
        if ($id < 1) {
            $this->setFlash('error', 'Invalid user ID.');
            return redirect()->to(site_url('users'));
        }
        if (($this->session->get('user_type') === 'user') && $id === (int)$this->session->get('user_id')) {
            $this->setFlash('error', 'You cannot deactivate your own account.');
            return redirect()->to(site_url('users'));
        }
        $row = $this->db->table('tbl_users')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $next = ((int)$row['status'] === 1) ? 0 : 1;
            $this->db->table('tbl_users')->where('id', $id)->update(['status' => $next]);
            $this->setFlash('success', "User status updated to " . ($next ? 'Active' : 'Inactive') . ".");
        }
        return redirect()->to(site_url('users'));
    }

    public function delete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id < 1) {
            $this->setFlash('error', 'Invalid user ID.');
            return redirect()->to(site_url('users'));
        }
        if (($this->session->get('user_type') === 'user') && $id === (int)$this->session->get('user_id')) {
            $this->setFlash('error', 'You cannot delete your own active account.');
            return redirect()->to(site_url('users'));
        }
        $this->db->table('tbl_users')->where('id', $id)->delete();
        $this->setFlash('success', 'User deleted.');
        return redirect()->to(site_url('users'));
    }
}
