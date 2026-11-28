<?php

namespace App\Libraries;

use Config\Database;

class FeeService
{
    /**
     * Split a total program fee across N semesters so the sum equals $totalFee
     * with exact precision.
     *
     * @return array<int, float>
     */
    public static function splitCourseFeeAcrossSemesters(float $totalFee, int $totalSemesters): array
    {
        $n = max(1, $totalSemesters);
        $roundedTotal = round(max(0.0, $totalFee), 2);
        $totalRupees = (int)floor($roundedTotal);
        $remainderPaise = (int)round(($roundedTotal - $totalRupees) * 100);

        if ($remainderPaise === 0) {
            $base = intdiv($totalRupees, $n);
            $rem = $totalRupees % $n;
            $out = [];
            for ($sem = 1; $sem <= $n; $sem++) {
                $out[$sem] = (float)($base + ($sem <= $rem ? 1 : 0));
            }
            return $out;
        }

        $totalPaise = (int)round($roundedTotal * 100);
        $baseP = intdiv($totalPaise, $n);
        $remP = $totalPaise % $n;
        $out = [];
        for ($sem = 1; $sem <= $n; $sem++) {
            $out[$sem] = round(($baseP + ($sem <= $remP ? 1 : 0)) / 100, 2);
        }
        return $out;
    }

    /**
     * @return array{created: int, skipped: int, courses: int}
     */
    public static function syncCourseFeeStructures(
        int $courseId = 0,
        string $academicYear = '2026-27',
        string $feeTitle = 'Semester Fee',
        ?string $baseDueDate = null
    ): array {
        $db = Database::connect();
        $year = trim($academicYear) !== '' ? mb_substr(trim($academicYear), 0, 20) : (date('Y') . '-' . substr((string)(date('Y') + 1), -2));
        $title = trim($feeTitle) !== '' ? mb_substr(trim($feeTitle), 0, 150) : 'Semester Fee';
        $dueStart = ($baseDueDate !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $baseDueDate))
            ? $baseDueDate
            : date('Y-m-d', strtotime('+30 days'));

        $builder = $db->table('tbl_course')
            ->select('id, coursename, total_semesters, fee')
            ->where('status', 'Active');
        if ($courseId > 0) {
            $builder->where('id', $courseId);
        }
        $courses = $builder->orderBy('id', 'ASC')->get()->getResultArray();

        $created = 0;
        $skipped = 0;
        $processedCourses = 0;

        $db->transException(true)->transStart();
        $baseTs = strtotime($dueStart) ?: strtotime('+30 days');
        foreach ($courses as $course) {
            $cid = (int)$course['id'];
            $sems = max(1, (int)$course['total_semesters']);
            $progFee = (float)$course['fee'];
            if ($progFee <= 0) {
                continue;
            }
            $processedCourses++;
            $allocations = self::splitCourseFeeAcrossSemesters($progFee, $sems);

            foreach ($allocations as $sem => $amt) {
                $exists = $db->table('tbl_fee_structures')
                    ->select('id')
                    ->where(['course_id' => $cid, 'semester' => $sem, 'academic_year' => $year, 'fee_title' => $title])
                    ->get()
                    ->getRowArray();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                $semDue = $sem === 1
                    ? $dueStart
                    : date('Y-m-d', strtotime('+' . (($sem - 1) * 6) . ' months', $baseTs));

                $db->table('tbl_fee_structures')->insert([
                    'course_id' => $cid,
                    'semester' => $sem,
                    'academic_year' => $year,
                    'fee_title' => $title,
                    'amount' => number_format($amt, 2, '.', ''),
                    'due_date' => $semDue,
                    'status' => 'Active',
                ]);
                $created++;
            }
        }
        $db->transComplete();

        return [
            'created' => $created,
            'skipped' => $skipped,
            'courses' => $processedCourses,
        ];
    }
}
