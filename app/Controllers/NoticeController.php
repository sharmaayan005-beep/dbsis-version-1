<?php

namespace App\Controllers;

use App\Libraries\NotificationService;

class NoticeController extends BaseController
{
    public function index()
    {
        $canManage = has_permission('notices.manage');
        $q = trim((string)$this->request->getGet('q'));
        $category = trim((string)$this->request->getGet('category'));
        $audience = trim((string)$this->request->getGet('audience'));
        $scope = trim((string)($this->request->getGet('scope') ?: 'active'));
        if (!$canManage && !in_array($scope, ['active', 'expired'], true)) $scope = 'active';
        if (!in_array($scope, ['active', 'expired', 'Draft', 'Archived', 'all'], true)) $scope = 'active';

        $stats = $this->db->query("
            SELECT
                SUM(CASE WHEN status='Published' AND publish_date <= CURDATE() AND (expiry_date IS NULL OR expiry_date >= CURDATE()) THEN 1 ELSE 0 END) AS active_count,
                SUM(CASE WHEN is_pinned=1 AND status='Published' THEN 1 ELSE 0 END) AS pinned_count,
                SUM(CASE WHEN priority='Urgent' AND status='Published' AND (expiry_date IS NULL OR expiry_date >= CURDATE()) THEN 1 ELSE 0 END) AS urgent_count,
                SUM(CASE WHEN status='Draft' THEN 1 ELSE 0 END) AS draft_count
            FROM tbl_notices
        ")->getRowArray() ?? [];

        $b = $this->db->table('tbl_notices n')->select('n.*, d.departmentname')->join('tbl_department d', 'n.department_id = d.id', 'left');
        if ($q !== '') $b->groupStart()->like('n.notice_code', $q)->orLike('n.title', $q)->orLike('n.content', $q)->groupEnd();
        if ($category !== '') $b->where('n.category', $category);
        if ($audience !== '') $b->where('n.target_audience', $audience);
        if ($scope === 'active') {
            $b->where('n.status', 'Published')->where('n.publish_date <= CURDATE()', null, false)->where('(n.expiry_date IS NULL OR n.expiry_date >= CURDATE())', null, false);
        } elseif ($scope === 'expired') {
            $b->where('n.status', 'Published')->where('n.expiry_date IS NOT NULL', null, false)->where('n.expiry_date < CURDATE()', null, false);
        } elseif ($scope === 'Draft' && $canManage) {
            $b->where('n.status', 'Draft');
        } elseif ($scope === 'Archived' && $canManage) {
            $b->where('n.status', 'Archived');
        }

        $notices = $b->orderBy('n.is_pinned', 'DESC')->orderBy('n.publish_date', 'DESC')->orderBy('n.id', 'DESC')->limit(50)->get()->getResultArray();
        $pageActions = $canManage ? '<a href="' . site_url('notices/manage') . '" class="erp-btn">' . erpIcon('plus', 15) . '<span>Publish Notice</span></a>' : '';

        return view('notices/index', [
            'pageTitle' => 'Campus Notice Board',
            'pageSubtitle' => 'Official announcements, exam circulars, event schedules, and campus alerts.',
            'pageActions' => $pageActions,
            'stats' => $stats,
            'notices' => $notices,
            'q' => $q,
            'category' => $category,
            'audience' => $audience,
            'scope' => $scope,
            'canManage' => $canManage,
        ]);
    }

    public function view(int $id)
    {
        $canManage = has_permission('notices.manage');
        $notice = $this->db->table('tbl_notices n')->select('n.*, d.departmentname')->join('tbl_department d', 'n.department_id = d.id', 'left')->where('n.id', $id)->get()->getRowArray();
        if (!$notice) {
            $this->setFlash('error', 'Notice not found.');
            return redirect()->to(site_url('notices'));
        }
        if ($notice['status'] !== 'Published' && !$canManage) {
            return $this->denyAccess('notices.manage');
        }

        $pageActions = '<a href="' . site_url('notices') . '" class="erp-btn erp-btn-secondary no-print">' . erpIcon('arrow-left', 14) . '<span>All Notices</span></a>'
            . ($canManage ? '<a href="' . site_url('notices/manage?id=' . $id) . '" class="erp-btn erp-btn-secondary no-print">' . erpIcon('edit', 14) . '<span>Edit</span></a>' : '')
            . '<button type="button" onclick="window.print()" class="erp-btn no-print">' . erpIcon('megaphone', 14) . '<span>Print Circular</span></button>';

        return view('notices/view', [
            'pageTitle' => $notice['title'],
            'pageSubtitle' => ($notice['notice_code'] ?? ('NTC-' . $id)) . ' · ' . $notice['category'] . ' Circular',
            'pageActions' => $pageActions,
            'notice' => $notice,
            'canManage' => $canManage,
        ]);
    }

    public function manage(?int $id = null)
    {
        $id = $id ?: (int)$this->request->getGet('id');
        $isEdit = $id > 0;
        $departments = $this->db->table('tbl_department')->orderBy('departmentname', 'ASC')->get()->getResultArray();

        $form = [
            'title' => '', 'content' => '', 'category' => 'General', 'priority' => 'Normal',
            'target_audience' => 'All', 'department_id' => '', 'publish_date' => date('Y-m-d'),
            'expiry_date' => '', 'is_pinned' => '0', 'status' => 'Published',
        ];
        if ($isEdit) {
            $ex = $this->db->table('tbl_notices')->where('id', $id)->get()->getRowArray();
            if (!$ex) {
                $this->setFlash('error', 'Notice not found.');
                return redirect()->to(site_url('notices'));
            }
            $form = [
                'title' => $ex['title'], 'content' => $ex['content'], 'category' => $ex['category'],
                'priority' => $ex['priority'], 'target_audience' => $ex['target_audience'],
                'department_id' => (string)($ex['department_id'] ?? ''), 'publish_date' => $ex['publish_date'],
                'expiry_date' => (string)($ex['expiry_date'] ?? ''), 'is_pinned' => (string)(int)$ex['is_pinned'], 'status' => $ex['status'],
            ];
        }

        $error = '';
        if ($this->request->getMethod() === 'POST') {
            foreach (array_keys($form) as $k) {
                $form[$k] = $k === 'is_pinned'
                    ? ($this->request->getPost('is_pinned') === '1' ? '1' : '0')
                    : trim((string)$this->request->getPost($k));
            }
            $deptId = ctype_digit($form['department_id']) ? (int)$form['department_id'] : null;

            if ($form['title'] === '' || $form['content'] === '') {
                $error = 'Notice title and content are required.';
            } elseif ($form['target_audience'] === 'Department' && !$deptId) {
                $error = 'Select a target department when audience is Department.';
            } elseif ($form['expiry_date'] !== '' && $form['expiry_date'] < $form['publish_date']) {
                $error = 'Expiry date must be on or after publish date.';
            } else {
                $useDeptId = $form['target_audience'] === 'Department' ? $deptId : null;
                $expiryVal = $form['expiry_date'] !== '' ? $form['expiry_date'] : null;
                $actor = NotificationService::getActor();
                $authorName = mb_substr(trim((string)($this->session->get('admin_name') ?? 'Administration')), 0, 150);

                if ($isEdit) {
                    $this->db->table('tbl_notices')->where('id', $id)->update([
                        'title' => $form['title'], 'content' => $form['content'], 'category' => $form['category'],
                        'priority' => $form['priority'], 'target_audience' => $form['target_audience'],
                        'department_id' => $useDeptId, 'publish_date' => $form['publish_date'],
                        'expiry_date' => $expiryVal, 'is_pinned' => (int)$form['is_pinned'], 'status' => $form['status'],
                    ]);
                    $noticeId = $id;
                    $flashMsg = 'Notice updated successfully.';
                } else {
                    $nextSeq = ((int)$this->db->query("SELECT COALESCE(MAX(id),0) AS m FROM tbl_notices")->getRow()->m) + 1;
                    $noticeCode = sprintf('NTC-%s-%04d', date('Y'), $nextSeq);
                    $this->db->table('tbl_notices')->insert([
                        'notice_code' => $noticeCode, 'title' => $form['title'], 'content' => $form['content'],
                        'category' => $form['category'], 'priority' => $form['priority'], 'target_audience' => $form['target_audience'],
                        'department_id' => $useDeptId, 'publish_date' => $form['publish_date'], 'expiry_date' => $expiryVal,
                        'is_pinned' => (int)$form['is_pinned'], 'status' => $form['status'],
                        'created_by_type' => $actor['type'], 'created_by_id' => $actor['id'], 'created_by_name' => $authorName,
                    ]);
                    $noticeId = (int)$this->db->insertID();
                    $flashMsg = "Notice {$noticeCode} created.";
                }

                if ($form['status'] === 'Published' && $form['publish_date'] <= date('Y-m-d')) {
                    $targetType = 'All';
                    $targetRoleId = null;
                    if (in_array($form['target_audience'], ['Faculty', 'Accountant'], true)) {
                        $rRow = $this->db->table('tbl_roles')->where('role_name', $form['target_audience'])->get()->getRowArray();
                        if ($rRow) { $targetType = 'Role'; $targetRoleId = (int)$rRow['id']; }
                    }
                    NotificationService::create([
                        'category' => 'Notice',
                        'title' => "[{$form['category']}] " . $form['title'],
                        'message' => mb_substr((string)preg_replace('/\s+/', ' ', $form['content']), 0, 220),
                        'link_url' => 'notices/view/' . $noticeId,
                        'target_type' => $targetType,
                        'target_role_id' => $targetRoleId,
                        'dedupe_key' => 'notice_' . $noticeId,
                        'created_by_name' => $authorName,
                    ]);
                }

                $this->setFlash('success', $flashMsg);
                return redirect()->to(site_url('notices/view/' . $noticeId));
            }
        }

        return view('notices/manage', [
            'pageTitle' => $isEdit ? 'Edit Notice' : 'Publish Notice',
            'pageSubtitle' => 'Draft or publish circulars with audience targeting and priority pinning.',
            'isEdit' => $isEdit,
            'id' => $id,
            'form' => $form,
            'departments' => $departments,
            'error' => $error,
        ]);
    }

    public function delete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id > 0) {
            $this->db->table('tbl_notifications')->where('dedupe_key', 'notice_' . $id)->delete();
            $this->db->table('tbl_notices')->where('id', $id)->delete();
            $this->setFlash('success', 'Notice deleted.');
        }
        return redirect()->to(site_url('notices'));
    }
}
