<?php

namespace App\Controllers\StudentPortal;

class NoticeController extends PortalBaseController
{
    public function index()
    {
        $student = $this->student();
        $deptId = (int)$student['department_id'];

        $notices = $this->db->query("
            SELECT n.*, d.departmentname
            FROM tbl_notices n
            LEFT JOIN tbl_department d ON n.department_id = d.id
            WHERE n.status = 'Published' AND n.publish_date <= CURDATE()
              AND (n.expiry_date IS NULL OR n.expiry_date >= CURDATE())
              AND (n.target_audience IN ('All', 'Students') OR (n.target_audience = 'Department' AND n.department_id = ?))
            ORDER BY n.is_pinned DESC, n.publish_date DESC, n.id DESC
        ", [$deptId])->getResultArray();

        return view('student/notices', [
            'pageTitle' => 'Campus Notices',
            'pageSubtitle' => 'Official student circulars and announcements.',
            'pageActions' => '<a href="' . site_url('student') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Portal Home</span></a>',
            'notices' => $notices,
        ]);
    }
}
