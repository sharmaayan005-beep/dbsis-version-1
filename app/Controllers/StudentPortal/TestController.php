<?php

namespace App\Controllers\StudentPortal;

use App\Libraries\NotificationService;

class TestController extends PortalBaseController
{
    public function index()
    {
        $student = $this->student();
        $stuId = (int)$student['id'];
        $courseId = (int)$student['course_id'];
        $sem = (int)$student['current_semester'];

        $tests = $this->db->query("
            SELECT t.*, s.subject_code, s.subject_name,
                   (SELECT COUNT(*) FROM tbl_online_test_questions q WHERE q.test_id = t.id) AS q_count,
                   a.id AS attempt_id, a.score, a.max_score, a.percentage, a.result_status, a.submitted_at
            FROM tbl_online_tests t
            LEFT JOIN tbl_subjects s ON t.subject_id = s.id
            LEFT JOIN tbl_online_test_attempts a ON a.test_id = t.id AND a.student_id = ?
            WHERE t.course_id = ? AND t.semester = ? AND (t.status = 'Published' OR a.id IS NOT NULL)
            ORDER BY (a.id IS NULL) DESC, t.id DESC
        ", [$stuId, $courseId, $sem])->getResultArray();

        return view('student/tests', [
            'pageTitle' => 'Online Tests',
            'pageSubtitle' => "Published MCQ assessments and practice tests for {$student['coursename']} · Semester {$sem}.",
            'pageActions' => '<a href="' . site_url('student') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Portal Home</span></a>',
            'tests' => $tests,
            'sem' => $sem,
        ]);
    }

    public function take(?int $testId = null)
    {
        $student = $this->student();
        $stuId = (int)$student['id'];
        $testId = $testId ?: (int)($this->request->getGet('id') ?: $this->request->getPost('test_id'));

        if ($testId < 1) {
            $this->setFlash('error', 'Invalid online test ID.');
            return redirect()->to(site_url('student/tests'));
        }

        $test = $this->db->table('tbl_online_tests t')
            ->select('t.*, s.subject_code, s.subject_name')
            ->join('tbl_subjects s', 't.subject_id = s.id', 'left')
            ->where(['t.id' => $testId, 't.course_id' => (int)$student['course_id'], 't.semester' => (int)$student['current_semester']])
            ->get()->getRowArray();

        if (!$test) {
            $this->setFlash('error', 'Online test not found for your enrolled course and semester.');
            return redirect()->to(site_url('student/tests'));
        }

        $questions = $this->db->table('tbl_online_test_questions')->where('test_id', $testId)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $existingAttempt = $this->db->table('tbl_online_test_attempts')->where(['test_id' => $testId, 'student_id' => $stuId])->get()->getRowArray();
        $error = '';

        if ($this->request->getMethod() === 'POST' && !$existingAttempt) {
            if ($test['status'] !== 'Published' || !$questions) {
                $error = 'This online test is not open for submissions.';
            } else {
                $submitted = (array)($this->request->getPost('answers') ?? []);
                $answersMap = [];
                $score = 0.0;
                $maxScore = 0.0;
                foreach ($questions as $q) {
                    $qid = (int)$q['id'];
                    $qMarks = (float)$q['marks'];
                    $maxScore += $qMarks;
                    $chosen = strtoupper(trim((string)($submitted[$qid] ?? '')));
                    if (!in_array($chosen, ['A', 'B', 'C', 'D'], true)) $chosen = '';
                    $answersMap[$qid] = $chosen;
                    if ($chosen !== '' && $chosen === strtoupper((string)$q['correct_option'])) $score += $qMarks;
                }
                $score = round($score, 2);
                $maxScore = round($maxScore, 2);
                $pct = $maxScore > 0 ? round(($score / $maxScore) * 100, 2) : 0.0;
                $resStatus = $score >= (float)$test['pass_marks'] ? 'Pass' : 'Fail';

                $this->db->query(
                    "INSERT INTO tbl_online_test_attempts (test_id, student_id, answers_json, score, max_score, percentage, result_status, submitted_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
                    [$testId, $stuId, json_encode($answersMap), $score, $maxScore, $pct, $resStatus]
                );

                NotificationService::create([
                    'category' => 'Academic',
                    'title' => "Online Test Submitted: {$test['title']}",
                    'message' => "Scored {$score}/{$maxScore} ({$pct}%) — {$resStatus}.",
                    'link_url' => "student/take-test/{$testId}",
                    'target_type' => 'Student',
                    'target_user_id' => $stuId,
                    'dedupe_key' => "stu_ot_{$testId}_{$stuId}",
                    'created_by_name' => 'Exam Portal',
                ]);

                $this->setFlash('success', "Test submitted! Score: {$score}/{$maxScore} ({$pct}%) — {$resStatus}.");
                return redirect()->to(site_url('student/take-test/' . $testId));
            }
        }

        return view('student/take_test', [
            'pageTitle' => $test['title'],
            'pageSubtitle' => ($test['subject_code'] ? $test['subject_code'] . ' · ' : '') . (int)$test['duration_minutes'] . ' mins',
            'pageActions' => '<a href="' . site_url('student/tests') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>All Tests</span></a>',
            'test' => $test,
            'questions' => $questions,
            'existingAttempt' => $existingAttempt,
            'error' => $error,
        ]);
    }
}
