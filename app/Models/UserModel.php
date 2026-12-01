<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table         = 'tbl_users';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['name', 'email', 'password', 'role_id', 'status'];

    protected $validationRules = [
        'name'  => 'required|min_length[2]|max_length[150]',
        'email' => 'required|valid_email|max_length[150]',
    ];

    public function findWithRole(int $id): ?array
    {
        return $this->db->table('tbl_users u')
            ->select('u.*, r.role_name')
            ->join('tbl_roles r', 'u.role_id = r.id', 'left')
            ->where('u.id', $id)
            ->get()
            ->getRowArray() ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function filterWithRole(string $search = '', string $roleId = '', string $status = ''): array
    {
        $builder = $this->db->table('tbl_users u')
            ->select('u.*, r.role_name')
            ->join('tbl_roles r', 'u.role_id = r.id', 'left');

        if ($search !== '') {
            $builder->groupStart()->like('u.name', $search)->orLike('u.email', $search)->groupEnd();
        }
        if ($roleId !== '' && ctype_digit($roleId)) {
            $builder->where('u.role_id', (int)$roleId);
        }
        if ($status === '1' || $status === '0') {
            $builder->where('u.status', (int)$status);
        }

        return $builder->orderBy('u.id', 'DESC')->get()->getResultArray();
    }
}
