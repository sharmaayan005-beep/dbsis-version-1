<?php

namespace App\Models;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table         = 'tbl_roles';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['role_name', 'description'];

    protected $validationRules = [
        'role_name' => 'required|max_length[100]',
    ];

    /**
     * Fetch roles with permission and user counts via grouped LEFT JOINs (avoids correlated subqueries).
     *
     * @return list<array<string, mixed>>
     */
    public function listWithCounts(): array
    {
        return $this->db->query("
            SELECT r.*,
                   COALESCE(rp.perm_count, 0) AS perm_count,
                   COALESCE(uc.user_count, 0) AS user_count
            FROM tbl_roles r
            LEFT JOIN (
                SELECT role_id, COUNT(*) AS perm_count FROM tbl_role_permissions GROUP BY role_id
            ) rp ON rp.role_id = r.id
            LEFT JOIN (
                SELECT role_id, COUNT(*) AS user_count FROM tbl_users GROUP BY role_id
            ) uc ON uc.role_id = r.id
            ORDER BY r.role_name ASC
        ")->getResultArray();
    }
}
