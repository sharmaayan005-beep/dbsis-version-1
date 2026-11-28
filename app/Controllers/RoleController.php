<?php

namespace App\Controllers;

use App\Libraries\RbacService;

class RoleController extends BaseController
{
    public function index()
    {
        if (!has_permission('roles.manage') && !has_permission('permissions.manage')) {
            return $this->denyAccess('roles.manage');
        }

        $roles = $this->db->query("
            SELECT r.*,
                   (SELECT COUNT(*) FROM tbl_role_permissions rp WHERE rp.role_id = r.id) AS perm_count,
                   (SELECT COUNT(*) FROM tbl_users u WHERE u.role_id = r.id) AS user_count
            FROM tbl_roles r
            ORDER BY r.role_name ASC
        ")->getResultArray();

        return view('roles/index', [
            'pageTitle' => 'Roles & Permissions',
            'pageSubtitle' => 'Define ERP roles and granular module capabilities.',
            'pageActions' => '<a href="' . site_url('roles/add') . '" class="erp-btn">' . erpIcon('plus', 15) . '<span>Add Role</span></a>',
            'roles' => $roles,
        ]);
    }

    public function add()
    {
        $error = '';
        $form = ['role_name' => '', 'description' => ''];

        if ($this->request->getMethod() === 'POST') {
            $form['role_name'] = trim((string)$this->request->getPost('role_name'));
            $form['description'] = trim((string)$this->request->getPost('description'));

            if ($form['role_name'] === '' || mb_strlen($form['role_name']) > 100) {
                $error = 'Role name is required (max 100 characters).';
            } elseif ($this->db->table('tbl_roles')->where('role_name', $form['role_name'])->countAllResults() > 0) {
                $error = 'A role with this name already exists.';
            } else {
                $this->db->table('tbl_roles')->insert([
                    'role_name' => $form['role_name'],
                    'description' => $form['description'] !== '' ? $form['description'] : null,
                ]);
                $newId = (int)$this->db->insertID();
                $this->setFlash('success', "Role '{$form['role_name']}' created. Configure permissions below.");
                return redirect()->to(site_url('roles/permissions/' . $newId));
            }
        }

        return view('roles/form', [
            'pageTitle' => 'Add Role',
            'pageSubtitle' => 'Create a new RBAC role.',
            'isEdit' => false,
            'form' => $form,
            'error' => $error,
        ]);
    }

    public function edit(int $id)
    {
        $role = $this->db->table('tbl_roles')->where('id', $id)->get()->getRowArray();
        if (!$role) {
            $this->setFlash('error', 'Role not found.');
            return redirect()->to(site_url('roles'));
        }
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            $roleName = trim((string)$this->request->getPost('role_name'));
            $desc = trim((string)$this->request->getPost('description'));
            $dup = $this->db->table('tbl_roles')->where('role_name', $roleName)->where('id !=', $id)->countAllResults();

            if ($roleName === '' || mb_strlen($roleName) > 100) {
                $error = 'Role name is required.';
            } elseif ($dup > 0) {
                $error = 'Another role already uses this name.';
            } else {
                $this->db->table('tbl_roles')->where('id', $id)->update([
                    'role_name' => $roleName,
                    'description' => $desc !== '' ? $desc : null,
                ]);
                $this->setFlash('success', "Role '{$roleName}' updated.");
                return redirect()->to(site_url('roles'));
            }
            $role['role_name'] = $roleName;
            $role['description'] = $desc;
        }

        return view('roles/form', [
            'pageTitle' => 'Edit Role',
            'pageSubtitle' => 'Update role metadata.',
            'isEdit' => true,
            'form' => $role,
            'error' => $error,
        ]);
    }

    public function permissions(int $id)
    {
        $role = $this->db->table('tbl_roles')->where('id', $id)->get()->getRowArray();
        if (!$role) {
            $this->setFlash('error', 'Role not found.');
            return redirect()->to(site_url('roles'));
        }

        if ($this->request->getMethod() === 'POST') {
            $selected = array_values(array_unique(array_filter(
                array_map('intval', (array)($this->request->getPost('permissions') ?? [])),
                fn($pid) => $pid > 0
            )));

            $this->db->transStart();
            $this->db->table('tbl_role_permissions')->where('role_id', $id)->delete();
            foreach ($selected as $pid) {
                $this->db->table('tbl_role_permissions')->insert(['role_id' => $id, 'permission_id' => $pid]);
            }
            $this->db->transComplete();
            RbacService::clearCache($id);

            $this->setFlash('success', "Permissions updated for '{$role['role_name']}'.");
            return redirect()->to(site_url('roles'));
        }

        $allPerms = $this->db->table('tbl_permissions')->orderBy('permission_name', 'ASC')->get()->getResultArray();
        $assignedIds = array_map('intval', array_column(
            $this->db->table('tbl_role_permissions')->select('permission_id')->where('role_id', $id)->get()->getResultArray(),
            'permission_id'
        ));

        return view('roles/permissions', [
            'pageTitle' => 'Permissions: ' . $role['role_name'],
            'pageSubtitle' => 'Select capabilities granted to this role.',
            'role' => $role,
            'allPerms' => $allPerms,
            'assignedIds' => array_flip($assignedIds),
        ]);
    }

    public function delete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id > 0) {
            $inUse = (int)$this->db->table('tbl_users')->where('role_id', $id)->countAllResults();
            if ($inUse > 0) {
                $this->setFlash('error', "Cannot delete role assigned to {$inUse} user(s). Reassign users first.");
            } else {
                $this->db->table('tbl_roles')->where('id', $id)->delete();
                RbacService::clearCache($id);
                $this->setFlash('success', 'Role deleted.');
            }
        }
        return redirect()->to(site_url('roles'));
    }
}
