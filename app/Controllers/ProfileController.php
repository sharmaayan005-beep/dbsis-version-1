<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class ProfileController extends BaseController
{
    public function index()
    {
        $ctx = $this->resolveProfileContext();
        if ($ctx === null) {
            return redirect()->to(site_url('login'));
        }

        $profileError = '';
        $form = $this->buildInitialForm($ctx);

        if ($this->request->getMethod() === 'POST') {
            $result = $this->handleProfileUpdate($ctx, $form);
            if ($result instanceof RedirectResponse) {
                return $result;
            }
            $profileError = $result['error'];
            $form = $result['form'];
        }

        return view('profile/index', [
            'pageTitle' => 'My Profile',
            'pageSubtitle' => 'Manage your personal details and account password.',
            'accountType' => $ctx['type'],
            'form' => $form,
            'admin' => $ctx['admin'],
            'user' => $ctx['user'],
            'faculty' => $ctx['faculty'],
            'student' => $ctx['student'],
            'profileError' => $profileError,
            'passwordError' => (string)($this->session->getFlashdata('profile_pw_error') ?? ''),
            'minPasswordLength' => $ctx['type'] === 'admin' ? 8 : 6,
        ]);
    }

    public function updatePassword()
    {
        $ctx = $this->resolveProfileContext();
        if ($ctx === null) {
            return redirect()->to(site_url('login'));
        }

        $currentPassword = (string)$this->request->getPost('current_password');
        $newPassword = (string)$this->request->getPost('new_password');
        $confirmPassword = (string)$this->request->getPost('confirm_password');
        $minLength = $ctx['type'] === 'admin' ? 8 : 6;

        $currentHash = match ($ctx['type']) {
            'admin' => (string)($ctx['admin']['password'] ?? ''),
            'user' => (string)($ctx['user']['password'] ?? ''),
            'student' => (string)($ctx['student']['portal_password'] ?? ''),
        };

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $this->session->setFlashdata('profile_pw_error', 'All password fields are required.');
            return redirect()->to(site_url('profile'));
        }

        if ($currentHash === '' || !password_verify($currentPassword, $currentHash)) {
            $this->session->setFlashdata('profile_pw_error', 'Current password is incorrect.');
            return redirect()->to(site_url('profile'));
        }

        if (mb_strlen($newPassword) < $minLength) {
            $this->session->setFlashdata('profile_pw_error', "New password must be at least {$minLength} characters.");
            return redirect()->to(site_url('profile'));
        }

        if ($newPassword !== $confirmPassword) {
            $this->session->setFlashdata('profile_pw_error', 'New password and confirmation do not match.');
            return redirect()->to(site_url('profile'));
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        if ($ctx['type'] === 'admin') {
            $this->db->table('tbl_admin')->where('id', (int)$ctx['admin']['id'])->update(['password' => $newHash]);
        } elseif ($ctx['type'] === 'user') {
            $this->db->table('tbl_users')->where('id', (int)$ctx['user']['id'])->update(['password' => $newHash]);
        } else {
            $this->db->table('tbl_students')->where('id', (int)$ctx['student']['id'])->update(['portal_password' => $newHash]);
        }

        $this->session->regenerate(true);
        $this->setFlash('success', 'Your password has been updated.');
        return redirect()->to(site_url('profile'));
    }

    /**
     * Resolve the active account context exclusively from session state.
     *
     * @return array{type: 'admin'|'user'|'student', admin: ?array, user: ?array, faculty: ?array, student: ?array}|null
     */
    private function resolveProfileContext(): ?array
    {
        $userType = (string)($this->session->get('user_type') ?? '');

        if ($userType === 'student' && !empty($this->session->get('student_id'))) {
            $student = $this->getStudentRow();
            if ($student === []) {
                return null;
            }
            return [
                'type' => 'student',
                'admin' => null,
                'user' => null,
                'faculty' => null,
                'student' => $student,
            ];
        }

        if ($userType === 'user' && !empty($this->session->get('user_id'))) {
            $userId = (int)$this->session->get('user_id');
            $user = $this->db->table('tbl_users u')
                ->select('u.*, r.role_name')
                ->join('tbl_roles r', 'u.role_id = r.id', 'left')
                ->where('u.id', $userId)
                ->limit(1)
                ->get()
                ->getRowArray();

            if (!$user || (int)$user['status'] !== 1) {
                return null;
            }

            $faculty = $this->db->table('tbl_faculty f')
                ->select('f.*, d.departmentname')
                ->join('tbl_department d', 'f.departmentid = d.id', 'left')
                ->where('f.user_id', $userId)
                ->limit(1)
                ->get()
                ->getRowArray() ?: null;

            return [
                'type' => 'user',
                'admin' => null,
                'user' => $user,
                'faculty' => $faculty,
                'student' => null,
            ];
        }

        $adminId = (int)$this->session->get('admin_id');
        if ($adminId > 0 && ($userType === 'admin' || $userType === '')) {
            $admin = $this->db->table('tbl_admin')
                ->where('id', $adminId)
                ->limit(1)
                ->get()
                ->getRowArray();

            if (!$admin) {
                return null;
            }

            return [
                'type' => 'admin',
                'admin' => $admin,
                'user' => null,
                'faculty' => null,
                'student' => null,
            ];
        }

        return null;
    }

    /**
     * @param array{type: 'admin'|'user'|'student', admin: ?array, user: ?array, faculty: ?array, student: ?array} $ctx
     * @return array<string, string>
     */
    private function buildInitialForm(array $ctx): array
    {
        if ($ctx['type'] === 'admin') {
            return [
                'fullname' => (string)($ctx['admin']['fullname'] ?? ''),
                'email' => (string)($ctx['admin']['email'] ?? ''),
            ];
        }

        if ($ctx['type'] === 'user') {
            return [
                'name' => (string)($ctx['user']['name'] ?? ''),
                'email' => (string)($ctx['user']['email'] ?? ''),
                'phone' => (string)($ctx['faculty']['phone'] ?? ''),
                'qualification' => (string)($ctx['faculty']['qualification'] ?? ''),
            ];
        }

        $stu = $ctx['student'] ?? [];
        return [
            'email' => (string)($stu['email'] ?? ''),
            'phone' => (string)($stu['phone'] ?? ''),
            'gender' => (string)($stu['gender'] ?? ''),
            'dob' => (string)($stu['dob'] ?? ''),
            'address' => (string)($stu['address'] ?? ''),
            'guardian_name' => (string)($stu['guardian_name'] ?? ''),
            'guardian_phone' => (string)($stu['guardian_phone'] ?? ''),
        ];
    }

    /**
     * @param array{type: 'admin'|'user'|'student', admin: ?array, user: ?array, faculty: ?array, student: ?array} $ctx
     * @param array<string, string> $form
     * @return RedirectResponse|array{error: string, form: array<string, string>}
     */
    private function handleProfileUpdate(array $ctx, array $form): RedirectResponse|array
    {
        if ($ctx['type'] === 'admin') {
            $form['fullname'] = trim((string)$this->request->getPost('fullname'));
            $form['email'] = trim((string)$this->request->getPost('email'));
            $adminId = (int)$ctx['admin']['id'];

            if ($form['fullname'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
                return ['error' => 'Valid full name and email address are required.', 'form' => $form];
            }

            $dup = $this->db->table('tbl_admin')
                ->where('email', $form['email'])
                ->where('id !=', $adminId)
                ->countAllResults();

            if ($dup > 0) {
                return ['error' => 'Another administrator account already uses this email.', 'form' => $form];
            }

            $this->db->table('tbl_admin')->where('id', $adminId)->update([
                'fullname' => $form['fullname'],
                'email' => $form['email'],
            ]);

            $this->session->set([
                'admin_name' => $form['fullname'],
                'admin_email' => $form['email'],
            ]);

            $this->setFlash('success', 'Your personal details have been updated.');
            return redirect()->to(site_url('profile'));
        }

        if ($ctx['type'] === 'user') {
            $form['name'] = trim((string)$this->request->getPost('name'));
            $form['email'] = trim((string)$this->request->getPost('email'));
            $form['phone'] = trim((string)$this->request->getPost('phone'));
            $form['qualification'] = trim((string)$this->request->getPost('qualification'));
            $userId = (int)$ctx['user']['id'];

            if ($form['name'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
                return ['error' => 'Valid full name and email address are required.', 'form' => $form];
            }

            $dupUser = $this->db->table('tbl_users')
                ->where('email', $form['email'])
                ->where('id !=', $userId)
                ->countAllResults();

            if ($dupUser > 0) {
                return ['error' => 'Another user already uses this email address.', 'form' => $form];
            }

            $faculty = $ctx['faculty'];
            if ($faculty !== null) {
                $dupFac = $this->db->table('tbl_faculty')
                    ->where('email', $form['email'])
                    ->where('id !=', (int)$faculty['id'])
                    ->countAllResults();

                if ($dupFac > 0) {
                    return ['error' => 'Another faculty profile already uses this email address.', 'form' => $form];
                }
            }

            $this->db->transStart();
            $this->db->table('tbl_users')->where('id', $userId)->update([
                'name' => $form['name'],
                'email' => $form['email'],
            ]);

            if ($faculty !== null) {
                $this->db->table('tbl_faculty')->where('id', (int)$faculty['id'])->update([
                    'fullname' => $form['name'],
                    'email' => $form['email'],
                    'phone' => $form['phone'] !== '' ? $form['phone'] : null,
                    'qualification' => $form['qualification'] !== '' ? $form['qualification'] : null,
                ]);
            }
            $this->db->transComplete();

            $this->session->set([
                'admin_name' => $form['name'],
                'admin_email' => $form['email'],
            ]);

            $this->setFlash('success', 'Your personal details have been updated.');
            return redirect()->to(site_url('profile'));
        }

        // Student self-service update (contact & personal fields only)
        $stuId = (int)$ctx['student']['id'];
        foreach (array_keys($form) as $field) {
            $form[$field] = trim((string)$this->request->getPost($field));
        }

        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Please enter a valid email address.', 'form' => $form];
        }

        if ($form['gender'] !== '' && !in_array($form['gender'], ['Male', 'Female', 'Other'], true)) {
            return ['error' => 'Please select a valid gender option.', 'form' => $form];
        }

        if ($form['dob'] !== '') {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $form['dob']);
            if (!$dt || $dt->format('Y-m-d') !== $form['dob']) {
                return ['error' => 'Date of birth must be a valid YYYY-MM-DD date.', 'form' => $form];
            }
        }

        $dupStu = $this->db->table('tbl_students')
            ->where('email', $form['email'])
            ->where('id !=', $stuId)
            ->countAllResults();

        if ($dupStu > 0) {
            return ['error' => 'Another student account already uses this email address.', 'form' => $form];
        }

        $this->db->table('tbl_students')->where('id', $stuId)->update([
            'email' => $form['email'],
            'phone' => $form['phone'] !== '' ? $form['phone'] : null,
            'gender' => $form['gender'] !== '' ? $form['gender'] : null,
            'dob' => $form['dob'] !== '' ? $form['dob'] : null,
            'address' => $form['address'] !== '' ? $form['address'] : null,
            'guardian_name' => $form['guardian_name'] !== '' ? $form['guardian_name'] : null,
            'guardian_phone' => $form['guardian_phone'] !== '' ? $form['guardian_phone'] : null,
        ]);

        $this->session->set([
            'admin_email' => $form['email'],
        ]);

        $this->setFlash('success', 'Your personal details have been updated.');
        return redirect()->to(site_url('profile'));
    }
}
