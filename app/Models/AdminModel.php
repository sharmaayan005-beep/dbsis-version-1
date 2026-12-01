<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminModel extends Model
{
    protected $table         = 'tbl_admin';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['fullname', 'email', 'password'];

    protected $validationRules = [
        'fullname' => 'required|min_length[2]|max_length[150]',
        'email'    => 'required|valid_email|max_length[150]',
    ];
}
