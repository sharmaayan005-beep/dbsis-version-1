<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPerformanceCompositeIndexes extends Migration
{
    public function up(): void
    {
        $this->ensureColumn(
            'tbl_online_test_attempts',
            'started_at',
            'ALTER TABLE `tbl_online_test_attempts` ADD COLUMN `started_at` DATETIME NULL AFTER `result_status`'
        );

        // Ensure result_status allows 'InProgress' for active test attempts
        $this->db->query("
            ALTER TABLE `tbl_online_test_attempts`
            MODIFY COLUMN `result_status` ENUM('InProgress', 'Pass', 'Fail') NOT NULL DEFAULT 'InProgress'
        ");

        $indexes = [
            ['tbl_attendance_sessions', 'idx_att_sess_course_sem_date', ['course_id', 'semester', 'attendance_date']],
            ['tbl_attendance_records', 'idx_att_rec_student_status', ['student_id', 'status', 'session_id']],
            ['tbl_student_fees', 'idx_sf_student_status_due', ['student_id', 'status', 'semester', 'due_date']],
            ['tbl_fee_payments', 'idx_fp_student_date', ['student_id', 'payment_date']],
            ['tbl_exam_results', 'idx_er_exam_subj_student', ['exam_id', 'subject_id', 'student_id']],
            ['tbl_library_issues', 'idx_lib_status_due_type', ['status', 'due_date', 'borrower_type']],
            ['tbl_notifications', 'idx_notif_cat_target_created', ['category', 'target_type', 'created_at']],
        ];

        foreach ($indexes as [$table, $indexName, $columns]) {
            $this->ensureIndex($table, $indexName, $columns);
        }
    }

    public function down(): void
    {
        $indexes = [
            ['tbl_attendance_sessions', 'idx_att_sess_course_sem_date'],
            ['tbl_attendance_records', 'idx_att_rec_student_status'],
            ['tbl_student_fees', 'idx_sf_student_status_due'],
            ['tbl_fee_payments', 'idx_fp_student_date'],
            ['tbl_exam_results', 'idx_er_exam_subj_student'],
            ['tbl_library_issues', 'idx_lib_status_due_type'],
            ['tbl_notifications', 'idx_notif_cat_target_created'],
        ];

        foreach ($indexes as [$table, $indexName]) {
            if ($this->indexExists($table, $indexName)) {
                $this->db->query("DROP INDEX `{$indexName}` ON `{$table}`");
            }
        }
    }

    private function ensureColumn(string $table, string $column, string $alterSql): void
    {
        $exists = $this->db->query(
            'SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
            [$table, $column]
        )->getRow();

        if (!$exists) {
            $this->db->query($alterSql);
        }
    }

    /**
     * @param list<string> $columns
     */
    private function ensureIndex(string $table, string $indexName, array $columns): void
    {
        if (!$this->indexExists($table, $indexName)) {
            $colsSql = implode(', ', array_map(static fn(string $c): string => "`{$c}`", $columns));
            $this->db->query("CREATE INDEX `{$indexName}` ON `{$table}` ({$colsSql})");
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $row = $this->db->query(
            'SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$table, $indexName]
        )->getRow();

        return $row !== null;
    }
}
