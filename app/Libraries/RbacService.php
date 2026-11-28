<?php

namespace App\Libraries;

use Config\Database;

class RbacService
{
    /** @var array<int, array<string, int>> */
    private static array $rolePermCache = [];

    public static function isStudentSession(): bool
    {
        $session = session();
        return ($session->get('user_type') === 'student') && !empty($session->get('student_id'));
    }

    public static function isSuperAdmin(): bool
    {
        $session = session();
        if (self::isStudentSession()) {
            return false;
        }
        return !empty($session->get('is_super_admin'))
            || (!empty($session->get('admin_id')) && ($session->get('user_type') ?? 'admin') === 'admin');
    }

    /**
     * @return array<string, int>
     */
    public static function getRolePermissionNames(int $roleId): array
    {
        if (isset(self::$rolePermCache[$roleId])) {
            return self::$rolePermCache[$roleId];
        }

        $db = Database::connect();
        $rows = $db->table('tbl_role_permissions rp')
            ->select('p.permission_name')
            ->join('tbl_permissions p', 'rp.permission_id = p.id')
            ->where('rp.role_id', $roleId)
            ->get()
            ->getResultArray();

        $names = array_column($rows, 'permission_name');
        self::$rolePermCache[$roleId] = array_flip($names);
        return self::$rolePermCache[$roleId];
    }

    public static function hasPermission(string $permissionName, ?int $roleId = null): bool
    {
        $session = session();
        if ($roleId === null) {
            if (self::isStudentSession()) {
                return false;
            }
            if (self::isSuperAdmin()) {
                return true;
            }
            $rid = $session->get('role_id');
            $roleId = $rid !== null ? (int)$rid : null;
        }

        if (!$roleId) {
            return false;
        }

        $perms = self::getRolePermissionNames($roleId);
        return isset($perms[$permissionName]);
    }

    public static function clearCache(?int $roleId = null): void
    {
        if ($roleId === null) {
            self::$rolePermCache = [];
        } else {
            unset(self::$rolePermCache[$roleId]);
        }
    }
}
