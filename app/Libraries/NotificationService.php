<?php

namespace App\Libraries;

use Config\Database;

class NotificationService
{
    public static function getActor(): array
    {
        $session = session();
        if ($session->get('user_type') === 'student') {
            return [
                'type' => 'student',
                'id' => (int)($session->get('student_id') ?? 0),
                'role_id' => null,
                'is_super_admin' => false,
            ];
        }
        if (RbacService::isSuperAdmin()) {
            return [
                'type' => 'admin',
                'id' => (int)($session->get('admin_id') ?? $session->get('user_id') ?? 0),
                'role_id' => null,
                'is_super_admin' => true,
            ];
        }
        $rid = $session->get('role_id');
        return [
            'type' => 'user',
            'id' => (int)($session->get('user_id') ?? 0),
            'role_id' => $rid !== null ? (int)$rid : null,
            'is_super_admin' => false,
        ];
    }

    public static function create(array $payload): void
    {
        $allowedCats = ['Notice', 'Library', 'Fees', 'Academic', 'System'];
        $allowedTargets = ['All', 'Admins', 'Role', 'User', 'Admin', 'Student'];

        $category = in_array($payload['category'] ?? '', $allowedCats, true) ? $payload['category'] : 'System';
        $targetType = in_array($payload['target_type'] ?? '', $allowedTargets, true) ? $payload['target_type'] : 'All';
        $title = mb_substr(trim((string)($payload['title'] ?? 'Notification')), 0, 180);
        $message = mb_substr(trim((string)($payload['message'] ?? '')), 0, 500);
        if ($title === '' || $message === '') {
            return;
        }

        $db = Database::connect();
        $db->query("
            INSERT IGNORE INTO tbl_notifications
                (category, title, message, link_url, target_type, target_role_id, target_user_id, dedupe_key, created_by_name)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $category,
            $title,
            $message,
            !empty($payload['link_url']) ? mb_substr(trim((string)$payload['link_url']), 0, 255) : null,
            $targetType,
            isset($payload['target_role_id']) && (int)$payload['target_role_id'] > 0 ? (int)$payload['target_role_id'] : null,
            isset($payload['target_user_id']) && (int)$payload['target_user_id'] > 0 ? (int)$payload['target_user_id'] : null,
            !empty($payload['dedupe_key']) ? mb_substr(trim((string)$payload['dedupe_key']), 0, 100) : null,
            !empty($payload['created_by_name']) ? mb_substr(trim((string)$payload['created_by_name']), 0, 150) : 'System',
        ]);
    }

    public static function syncSystemNotifications(): void
    {
        static $synced = false;
        if ($synced) {
            return;
        }
        $synced = true;

        try {
            $db = Database::connect();
            $feeRoles = array_column($db->query("SELECT DISTINCT rp.role_id FROM tbl_role_permissions rp INNER JOIN tbl_permissions p ON rp.permission_id = p.id WHERE p.permission_name = 'fees.view'")->getResultArray(), 'role_id');
            $libRoles = array_column($db->query("SELECT DISTINCT rp.role_id FROM tbl_role_permissions rp INNER JOIN tbl_permissions p ON rp.permission_id = p.id WHERE p.permission_name = 'library.view'")->getResultArray(), 'role_id');

            $overdueFees = $db->query("
                SELECT sf.id, sf.invoice_no, sf.due_date, (sf.net_amount - sf.paid_amount) AS balance,
                       st.fullname, st.admission_no
                FROM tbl_student_fees sf
                INNER JOIN tbl_students st ON sf.student_id = st.id
                WHERE sf.status IN ('Pending', 'Partial') AND sf.net_amount > sf.paid_amount AND sf.due_date < CURDATE()
                ORDER BY sf.due_date ASC LIMIT 25
            ")->getResultArray();

            foreach ($overdueFees as $inv) {
                $title = "Overdue Fee: {$inv['invoice_no']}";
                $msg = "{$inv['fullname']} ({$inv['admission_no']}) has ₹" . number_format((float)$inv['balance'], 2) . " overdue since {$inv['due_date']}.";
                $link = 'fees/dues?status=overdue&q=' . rawurlencode($inv['invoice_no']);
                self::create(['category' => 'Fees', 'title' => $title, 'message' => $msg, 'link_url' => $link, 'target_type' => 'Admins', 'dedupe_key' => "fee_ovd_adm_{$inv['id']}_{$inv['due_date']}", 'created_by_name' => 'Finance Monitor']);
                foreach ($feeRoles as $rid) {
                    $rid = (int)$rid;
                    self::create(['category' => 'Fees', 'title' => $title, 'message' => $msg, 'link_url' => $link, 'target_type' => 'Role', 'target_role_id' => $rid, 'dedupe_key' => "fee_ovd_r{$rid}_{$inv['id']}_{$inv['due_date']}", 'created_by_name' => 'Finance Monitor']);
                }
            }

            $overdueLoans = $db->query("
                SELECT li.id, li.issue_no, li.due_date, b.title AS book_title, li.borrower_type,
                       st.fullname AS student_name, st.admission_no, f.fullname AS faculty_name
                FROM tbl_library_issues li
                INNER JOIN tbl_library_books b ON li.book_id = b.id
                LEFT JOIN tbl_students st ON li.student_id = st.id
                LEFT JOIN tbl_faculty f ON li.faculty_id = f.id
                WHERE li.status = 'Issued' AND li.due_date < CURDATE()
                ORDER BY li.due_date ASC LIMIT 25
            ")->getResultArray();

            foreach ($overdueLoans as $loan) {
                $borrower = $loan['borrower_type'] === 'Faculty' ? ($loan['faculty_name'] ?? 'Faculty') : (($loan['student_name'] ?? 'Student') . (!empty($loan['admission_no']) ? " ({$loan['admission_no']})" : ''));
                $title = "Overdue Book: {$loan['issue_no']}";
                $msg = "'{$loan['book_title']}' borrowed by {$borrower} was due on {$loan['due_date']}.";
                $link = 'library/issues?status=overdue&q=' . rawurlencode($loan['issue_no']);
                self::create(['category' => 'Library', 'title' => $title, 'message' => $msg, 'link_url' => $link, 'target_type' => 'Admins', 'dedupe_key' => "lib_ovd_adm_{$loan['id']}_{$loan['due_date']}", 'created_by_name' => 'Library Monitor']);
                foreach ($libRoles as $rid) {
                    $rid = (int)$rid;
                    self::create(['category' => 'Library', 'title' => $title, 'message' => $msg, 'link_url' => $link, 'target_type' => 'Role', 'target_role_id' => $rid, 'dedupe_key' => "lib_ovd_r{$rid}_{$loan['id']}_{$loan['due_date']}", 'created_by_name' => 'Library Monitor']);
                }
            }
        } catch (\Throwable $e) {
            // Safe skip
        }
    }

    private static function buildVisibilitySql(array $actor): array
    {
        if ($actor['is_super_admin']) {
            return ["(n.target_type IN ('All', 'Admins') OR (n.target_type = 'Admin' AND n.target_user_id = ?) OR n.category = 'Notice')", [$actor['id']]];
        }
        if ($actor['type'] === 'student') {
            return ["(n.target_type = 'All' OR (n.target_type = 'Student' AND n.target_user_id = ?))", [$actor['id']]];
        }
        if ($actor['role_id'] !== null) {
            return ["(n.target_type = 'All' OR (n.target_type = 'Role' AND n.target_role_id = ?) OR (n.target_type = 'User' AND n.target_user_id = ?))", [$actor['role_id'], $actor['id']]];
        }
        return ["(n.target_type = 'All' OR (n.target_type = 'User' AND n.target_user_id = ?))", [$actor['id']]];
    }

    public static function getVisible(string $category = '', string $readFilter = 'all', int $limit = 30, int $offset = 0): array
    {
        $actor = self::getActor();
        if ($actor['id'] < 1) {
            return ['rows' => [], 'total' => 0, 'unread' => 0];
        }
        self::syncSystemNotifications();
        $db = Database::connect();
        [$visSql, $visParams] = self::buildVisibilitySql($actor);
        $where = [$visSql];
        $params = $visParams;

        if ($category !== '' && in_array($category, ['Notice', 'Library', 'Fees', 'Academic', 'System'], true)) {
            $where[] = 'n.category = ?';
            $params[] = $category;
        }
        if ($readFilter === 'unread') {
            $where[] = 'nr.notification_id IS NULL';
        } elseif ($readFilter === 'read') {
            $where[] = 'nr.notification_id IS NOT NULL';
        }
        $whereSql = implode(' AND ', $where);

        $total = (int)$db->query("SELECT COUNT(*) AS cnt FROM tbl_notifications n LEFT JOIN tbl_notification_reads nr ON nr.notification_id = n.id AND nr.actor_type = ? AND nr.actor_id = ? WHERE $whereSql", array_merge([$actor['type'], $actor['id']], $params))->getRow()->cnt;
        $rows = $db->query("SELECT n.*, (nr.notification_id IS NOT NULL) AS is_read, nr.read_at FROM tbl_notifications n LEFT JOIN tbl_notification_reads nr ON nr.notification_id = n.id AND nr.actor_type = ? AND nr.actor_id = ? WHERE $whereSql ORDER BY (nr.notification_id IS NULL) DESC, n.created_at DESC, n.id DESC LIMIT $limit OFFSET $offset", array_merge([$actor['type'], $actor['id']], $params))->getResultArray();
        $unread = (int)$db->query("SELECT COUNT(*) AS cnt FROM tbl_notifications n LEFT JOIN tbl_notification_reads nr ON nr.notification_id = n.id AND nr.actor_type = ? AND nr.actor_id = ? WHERE $visSql AND nr.notification_id IS NULL", array_merge([$actor['type'], $actor['id']], $visParams))->getRow()->cnt;

        return ['rows' => $rows, 'total' => $total, 'unread' => $unread];
    }

    public static function markRead(int $notificationId): void
    {
        $actor = self::getActor();
        if ($actor['id'] < 1 || $notificationId < 1) {
            return;
        }
        $db = Database::connect();
        [$visSql, $visParams] = self::buildVisibilitySql($actor);
        $visible = $db->query(
            "SELECT n.id FROM tbl_notifications n WHERE n.id = ? AND {$visSql} LIMIT 1",
            array_merge([$notificationId], $visParams)
        )->getRow();
        if (!$visible) {
            return;
        }
        $db->query("INSERT IGNORE INTO tbl_notification_reads (notification_id, actor_type, actor_id) VALUES (?, ?, ?)", [$notificationId, $actor['type'], $actor['id']]);
    }

    public static function markAllRead(): void
    {
        $actor = self::getActor();
        if ($actor['id'] < 1) {
            return;
        }
        [$visSql, $visParams] = self::buildVisibilitySql($actor);
        Database::connect()->query("INSERT IGNORE INTO tbl_notification_reads (notification_id, actor_type, actor_id) SELECT n.id, ?, ? FROM tbl_notifications n WHERE $visSql", array_merge([$actor['type'], $actor['id']], $visParams));
    }
}
