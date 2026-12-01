<?php

namespace App\Models;

use CodeIgniter\Model;

class NoticeModel extends Model
{
    protected $table         = 'tbl_notices';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'notice_code', 'title', 'content', 'category', 'priority',
        'target_audience', 'department_id', 'publish_date', 'expiry_date',
        'is_pinned', 'status', 'posted_by_name',
    ];

    protected $validationRules = [
        'notice_code'     => 'required|max_length[40]',
        'title'           => 'required|max_length[200]',
        'content'         => 'required',
        'priority'        => 'in_list[Normal,Important,Urgent]',
        'target_audience' => 'in_list[All,Students,Faculty,Department]',
        'status'          => 'in_list[Draft,Published,Archived]',
    ];
}
