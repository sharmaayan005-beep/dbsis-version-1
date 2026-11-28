<?php

namespace App\Controllers;

use App\Libraries\NotificationService;

class LibraryController extends BaseController
{
    public function index()
    {
        $canManage = has_permission('library.manage');
        $q = trim((string)$this->request->getGet('q'));
        $category = trim((string)$this->request->getGet('category'));
        $statusFilter = trim((string)($this->request->getGet('status') ?: 'Active'));
        if (!in_array($statusFilter, ['Active', 'Archived', 'all'], true)) $statusFilter = 'Active';
        $availability = trim((string)($this->request->getGet('availability') ?: 'all'));

        $kpis = $this->db->query("SELECT COUNT(*) AS total_titles, COALESCE(SUM(CASE WHEN status='Active' THEN total_copies ELSE 0 END),0) AS total_copies, COALESCE(SUM(CASE WHEN status='Active' THEN available_copies ELSE 0 END),0) AS available_copies FROM tbl_library_books")->getRowArray() ?? [];
        $issueKpis = $this->db->query("SELECT SUM(CASE WHEN status='Issued' THEN 1 ELSE 0 END) AS issued_count, SUM(CASE WHEN status='Issued' AND due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_count FROM tbl_library_issues")->getRowArray() ?? [];
        $categories = array_column($this->db->query("SELECT DISTINCT category FROM tbl_library_books ORDER BY category ASC")->getResultArray(), 'category');

        $b = $this->db->table('tbl_library_books b')->select("b.*, (SELECT COUNT(*) FROM tbl_library_issues i WHERE i.book_id = b.id AND i.status = 'Issued') AS active_loans");
        if ($q !== '') {
            $b->groupStart()->like('b.accession_code', $q)->orLike('b.isbn', $q)->orLike('b.title', $q)->orLike('b.author', $q)->orLike('b.publisher', $q)->groupEnd();
        }
        if ($category !== '') $b->where('b.category', $category);
        if ($statusFilter !== 'all') $b->where('b.status', $statusFilter);
        if ($availability === 'available') $b->where('b.available_copies >', 0);
        elseif ($availability === 'out') $b->where('b.available_copies', 0);

        $books = $b->orderBy('b.id', 'DESC')->limit(100)->get()->getResultArray();
        $pageActions = '<a href="' . site_url('library/issues') . '" class="erp-btn erp-btn-secondary">' . erpIcon('book-open', 14) . '<span>Circulation Ledger</span></a>'
            . ($canManage ? '<a href="' . site_url('library/issue') . '" class="erp-btn erp-btn-secondary">' . erpIcon('plus', 14) . '<span>Issue Book</span></a>' : '')
            . ($canManage ? '<a href="' . site_url('library/book-form') . '" class="erp-btn">' . erpIcon('plus', 15) . '<span>Add Book</span></a>' : '');

        return view('library/index', [
            'pageTitle' => 'Library Catalog',
            'pageSubtitle' => 'Manage book inventory, copy availability, and student/faculty circulation.',
            'pageActions' => $pageActions,
            'kpis' => $kpis,
            'issueKpis' => $issueKpis,
            'categories' => $categories,
            'books' => $books,
            'q' => $q,
            'category' => $category,
            'statusFilter' => $statusFilter,
            'availability' => $availability,
            'canManage' => $canManage,
        ]);
    }

    public function bookForm(?int $id = null)
    {
        $id = $id ?: (int)$this->request->getGet('id');
        $isEdit = $id > 0;
        $issuedCount = 0;

        if ($isEdit) {
            $book = $this->db->table('tbl_library_books')->where('id', $id)->get()->getRowArray();
            if (!$book) {
                $this->setFlash('error', 'Book record not found.');
                return redirect()->to(site_url('library'));
            }
            $issuedCount = (int)$this->db->table('tbl_library_issues')->where(['book_id' => $id, 'status' => 'Issued'])->countAllResults();
        } else {
            $nextSeq = ((int)$this->db->query("SELECT COALESCE(MAX(id),0) AS m FROM tbl_library_books")->getRow()->m) + 1;
            $book = [
                'accession_code' => sprintf('ACC-%04d', $nextSeq),
                'isbn' => '', 'title' => '', 'author' => '', 'publisher' => '', 'category' => 'General',
                'shelf_location' => '', 'total_copies' => '1', 'available_copies' => '1', 'status' => 'Active',
            ];
        }

        $error = '';
        if ($this->request->getMethod() === 'POST') {
            foreach (['accession_code', 'isbn', 'title', 'author', 'publisher', 'category', 'shelf_location', 'total_copies', 'status'] as $k) {
                $book[$k] = trim((string)$this->request->getPost($k));
            }
            $totalCopies = (int)$book['total_copies'];

            if ($book['accession_code'] === '' || $book['title'] === '' || $book['author'] === '' || $book['category'] === '') {
                $error = 'Accession code, title, author, and category are required.';
            } elseif ($totalCopies < 1 || $totalCopies > 5000) {
                $error = 'Total copies must be between 1 and 5000.';
            } else {
                try {
                    if ($isEdit) {
                        $this->db->transException(true)->transStart();
                        $liveIssued = (int)$this->db->query("SELECT COUNT(*) AS c FROM tbl_library_issues WHERE book_id = ? AND status = 'Issued' FOR UPDATE", [$id])->getRow()->c;
                        if ($totalCopies < $liveIssued) {
                            throw new \RuntimeException("Cannot set total copies ($totalCopies) lower than currently issued copies ($liveIssued).");
                        }
                        $this->db->table('tbl_library_books')->where('id', $id)->update([
                            'accession_code' => $book['accession_code'],
                            'isbn' => $book['isbn'] !== '' ? $book['isbn'] : null,
                            'title' => $book['title'],
                            'author' => $book['author'],
                            'publisher' => $book['publisher'] !== '' ? mb_substr($book['publisher'], 0, 150) : null,
                            'category' => $book['category'],
                            'shelf_location' => $book['shelf_location'] !== '' ? mb_substr($book['shelf_location'], 0, 60) : null,
                            'total_copies' => $totalCopies,
                            'available_copies' => $totalCopies - $liveIssued,
                            'status' => in_array($book['status'], ['Active', 'Archived'], true) ? $book['status'] : 'Active',
                        ]);
                        $this->db->transComplete();
                        $this->setFlash('success', "Book '{$book['title']}' updated.");
                    } else {
                        $this->db->table('tbl_library_books')->insert([
                            'accession_code' => $book['accession_code'],
                            'isbn' => $book['isbn'] !== '' ? $book['isbn'] : null,
                            'title' => $book['title'],
                            'author' => $book['author'],
                            'publisher' => $book['publisher'] !== '' ? mb_substr($book['publisher'], 0, 150) : null,
                            'category' => $book['category'],
                            'shelf_location' => $book['shelf_location'] !== '' ? mb_substr($book['shelf_location'], 0, 60) : null,
                            'total_copies' => $totalCopies,
                            'available_copies' => $totalCopies,
                            'status' => in_array($book['status'], ['Active', 'Archived'], true) ? $book['status'] : 'Active',
                        ]);
                        $this->setFlash('success', "Book '{$book['title']}' added to catalog.");
                    }
                    return redirect()->to(site_url('library'));
                } catch (\Throwable $e) {
                    $this->db->transRollback();
                    $error = $e->getMessage() ?: 'Duplicate accession code or invalid book data.';
                }
            }
        }

        return view('library/book_form', [
            'pageTitle' => $isEdit ? 'Edit Book' : 'Add Book',
            'pageSubtitle' => 'Maintain accession code, ISBN, copy count, and shelf location.',
            'isEdit' => $isEdit,
            'id' => $id,
            'book' => $book,
            'issuedCount' => $issuedCount,
            'error' => $error,
        ]);
    }

    public function issues()
    {
        $canManage = has_permission('library.manage');
        $q = trim((string)$this->request->getGet('q'));
        $statusFilter = trim((string)($this->request->getGet('status') ?: 'issued'));
        if (!in_array($statusFilter, ['issued', 'overdue', 'Returned', 'Lost', 'all'], true)) $statusFilter = 'issued';
        $borrowerFilter = trim((string)($this->request->getGet('borrower_type') ?: 'all'));

        $kpi = $this->db->query("SELECT SUM(CASE WHEN status='Issued' THEN 1 ELSE 0 END) AS active_issues, SUM(CASE WHEN status='Issued' AND due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_issues, SUM(CASE WHEN status='Returned' THEN 1 ELSE 0 END) AS returned_count, COALESCE(SUM(fine_amount),0) AS total_fines FROM tbl_library_issues")->getRowArray() ?? [];

        $b = $this->db->table('tbl_library_issues i')
            ->select('i.*, b.title AS book_title, b.accession_code, st.fullname AS student_name, st.admission_no, f.fullname AS faculty_name, f.employee_code')
            ->join('tbl_library_books b', 'i.book_id = b.id')
            ->join('tbl_students st', 'i.student_id = st.id', 'left')
            ->join('tbl_faculty f', 'i.faculty_id = f.id', 'left');

        if ($q !== '') {
            $b->groupStart()->like('i.issue_no', $q)->orLike('b.title', $q)->orLike('b.accession_code', $q)->orLike('st.fullname', $q)->orLike('st.admission_no', $q)->orLike('f.fullname', $q)->groupEnd();
        }
        if ($statusFilter === 'issued') $b->where('i.status', 'Issued');
        elseif ($statusFilter === 'overdue') $b->where('i.status', 'Issued')->where('i.due_date < CURDATE()', null, false);
        elseif (in_array($statusFilter, ['Returned', 'Lost'], true)) $b->where('i.status', $statusFilter);
        if (in_array($borrowerFilter, ['Student', 'Faculty'], true)) $b->where('i.borrower_type', $borrowerFilter);

        $issues = $b->orderBy("(i.status='Issued' AND i.due_date < CURDATE())", 'DESC', false)->orderBy('i.due_date', 'ASC')->orderBy('i.id', 'DESC')->limit(100)->get()->getResultArray();

        return view('library/issues', [
            'pageTitle' => 'Library Circulation Ledger',
            'pageSubtitle' => 'Monitor issued books, track overdue returns, and collect library fines.',
            'pageActions' => '<a href="' . site_url('library') . '" class="erp-btn erp-btn-secondary">' . erpIcon('library', 14) . '<span>Catalog</span></a>'
                . ($canManage ? '<a href="' . site_url('library/issue') . '" class="erp-btn">' . erpIcon('plus', 15) . '<span>Issue Book</span></a>' : ''),
            'kpi' => $kpi,
            'issues' => $issues,
            'q' => $q,
            'statusFilter' => $statusFilter,
            'borrowerFilter' => $borrowerFilter,
            'canManage' => $canManage,
        ]);
    }

    public function issue()
    {
        $books = $this->db->table('tbl_library_books')->where(['status' => 'Active', 'available_copies >' => 0])->orderBy('title', 'ASC')->get()->getResultArray();
        $students = $this->db->table('tbl_students st')->select('st.id, st.admission_no, st.fullname, c.coursename')->join('tbl_course c', 'st.course_id = c.id')->where('st.status', 'Active')->orderBy('st.fullname', 'ASC')->get()->getResultArray();
        $facultyList = $this->db->table('tbl_faculty')->where('status', 'Active')->orderBy('fullname', 'ASC')->get()->getResultArray();

        $form = [
            'book_id' => (string)$this->request->getGet('book_id'),
            'borrower_type' => $this->request->getGet('faculty_id') ? 'Faculty' : 'Student',
            'student_id' => (string)$this->request->getGet('student_id'),
            'faculty_id' => (string)$this->request->getGet('faculty_id'),
            'issue_date' => date('Y-m-d'),
            'due_date' => date('Y-m-d', strtotime('+14 days')),
            'remarks' => '',
        ];
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            foreach (array_keys($form) as $k) {
                $form[$k] = trim((string)$this->request->getPost($k));
            }
            $bookId = (int)$form['book_id'];
            $studentId = (int)$form['student_id'];
            $facultyId = (int)$form['faculty_id'];

            if ($bookId < 1 || !in_array($form['borrower_type'], ['Student', 'Faculty'], true) || $form['due_date'] < $form['issue_date']) {
                $error = 'Select book, valid borrower, and valid issue/due dates.';
            } else {
                try {
                    $this->db->transException(true)->transStart();
                    $lockedBook = $this->db->query("SELECT * FROM tbl_library_books WHERE id = ? FOR UPDATE", [$bookId])->getRowArray();
                    if (!$lockedBook || $lockedBook['status'] !== 'Active' || (int)$lockedBook['available_copies'] < 1) {
                        throw new \RuntimeException('Selected book is unavailable.');
                    }
                    if ($form['borrower_type'] === 'Student') {
                        $borrower = $this->db->table('tbl_students')->where(['id' => $studentId, 'status' => 'Active'])->get()->getRowArray();
                        if (!$borrower) throw new \RuntimeException('Selected student is not active.');
                        if ($this->db->table('tbl_library_issues')->where(['book_id' => $bookId, 'borrower_type' => 'Student', 'student_id' => $studentId, 'status' => 'Issued'])->countAllResults() > 0) {
                            throw new \RuntimeException("This student already has an active loan for '{$lockedBook['title']}'.");
                        }
                        $useStu = $studentId;
                        $useFac = null;
                    } else {
                        $borrower = $this->db->table('tbl_faculty')->where(['id' => $facultyId, 'status' => 'Active'])->get()->getRowArray();
                        if (!$borrower) throw new \RuntimeException('Selected faculty member is not active.');
                        if ($this->db->table('tbl_library_issues')->where(['book_id' => $bookId, 'borrower_type' => 'Faculty', 'faculty_id' => $facultyId, 'status' => 'Issued'])->countAllResults() > 0) {
                            throw new \RuntimeException("This faculty member already has an active loan for '{$lockedBook['title']}'.");
                        }
                        $useStu = null;
                        $useFac = $facultyId;
                    }

                    $nextSeq = ((int)$this->db->query("SELECT COALESCE(MAX(id),0) AS m FROM tbl_library_issues")->getRow()->m) + 1;
                    $issueNo = sprintf('LIB-%s-%04d', date('Y'), $nextSeq);
                    $this->db->table('tbl_library_issues')->insert([
                        'issue_no' => $issueNo,
                        'book_id' => $bookId,
                        'borrower_type' => $form['borrower_type'],
                        'student_id' => $useStu,
                        'faculty_id' => $useFac,
                        'issue_date' => $form['issue_date'],
                        'due_date' => $form['due_date'],
                        'fine_amount' => '0.00',
                        'fine_paid' => 0,
                        'status' => 'Issued',
                        'issued_by_name' => mb_substr((string)($this->session->get('admin_name') ?? 'Admin'), 0, 150),
                        'remarks' => $form['remarks'] !== '' ? mb_substr($form['remarks'], 0, 255) : null,
                    ]);
                    $this->db->query("UPDATE tbl_library_books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0", [$bookId]);
                    $this->db->transComplete();

                    NotificationService::create([
                        'category' => 'Library',
                        'title' => "Book issued ({$issueNo})",
                        'message' => "{$lockedBook['title']} issued to {$borrower['fullname']} until {$form['due_date']}",
                        'link_url' => 'library/issues',
                        'target_type' => 'All',
                        'created_by_name' => (string)($this->session->get('admin_name') ?? 'Admin'),
                    ]);
                    $this->setFlash('success', "Book issued ({$issueNo}) to {$borrower['fullname']}.");
                    return redirect()->to(site_url('library/issues'));
                } catch (\Throwable $e) {
                    $this->db->transRollback();
                    $error = $e->getMessage();
                }
            }
        }

        return view('library/issue', [
            'pageTitle' => 'Issue Library Book',
            'pageSubtitle' => 'Check out an available book to an active student or faculty member.',
            'books' => $books,
            'students' => $students,
            'facultyList' => $facultyList,
            'form' => $form,
            'error' => $error,
        ]);
    }

    public function returnBook(int $id)
    {
        $issue = $this->db->table('tbl_library_issues i')
            ->select('i.*, b.title AS book_title, b.accession_code, b.author, st.fullname AS student_name, st.admission_no, f.fullname AS faculty_name, f.employee_code')
            ->join('tbl_library_books b', 'i.book_id = b.id')
            ->join('tbl_students st', 'i.student_id = st.id', 'left')
            ->join('tbl_faculty f', 'i.faculty_id = f.id', 'left')
            ->where('i.id', $id)->get()->getRowArray();

        if (!$issue || $issue['status'] !== 'Issued') {
            $this->setFlash('info', $issue ? "Issue {$issue['issue_no']} is already {$issue['status']}." : 'Circulation record not found.');
            return redirect()->to(site_url('library/issues'));
        }

        $today = date('Y-m-d');
        $daysLate = $today > $issue['due_date'] ? max(0, (int)floor((strtotime($today) - strtotime($issue['due_date'])) / 86400)) : 0;
        $form = [
            'resolution' => 'Returned',
            'return_date' => $today,
            'fine_amount' => number_format($daysLate * 5.0, 2, '.', ''),
            'fine_paid' => $daysLate > 0 ? '1' : '0',
            'remarks' => (string)($issue['remarks'] ?? ''),
        ];
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            $form['resolution'] = trim((string)($this->request->getPost('resolution') ?: 'Returned'));
            $form['return_date'] = trim((string)($this->request->getPost('return_date') ?: $today));
            $form['fine_amount'] = trim((string)($this->request->getPost('fine_amount') ?: '0'));
            $form['fine_paid'] = $this->request->getPost('fine_paid') === '1' ? '1' : '0';
            $form['remarks'] = trim((string)$this->request->getPost('remarks'));

            if (!in_array($form['resolution'], ['Returned', 'Lost'], true) || $form['return_date'] < $issue['issue_date'] || !is_numeric($form['fine_amount']) || (float)$form['fine_amount'] < 0) {
                $error = 'Invalid resolution, return date, or fine amount.';
            } else {
                $this->db->transException(true)->transStart();
                $lockedIssue = $this->db->query("SELECT * FROM tbl_library_issues WHERE id = ? FOR UPDATE", [$id])->getRowArray();
                if ($lockedIssue && $lockedIssue['status'] === 'Issued') {
                    $this->db->table('tbl_library_issues')->where('id', $id)->update([
                        'return_date' => $form['return_date'],
                        'fine_amount' => number_format((float)$form['fine_amount'], 2, '.', ''),
                        'fine_paid' => (int)$form['fine_paid'],
                        'status' => $form['resolution'],
                        'remarks' => $form['remarks'] !== '' ? mb_substr($form['remarks'], 0, 255) : null,
                    ]);
                    if ($form['resolution'] === 'Returned') {
                        $this->db->query("UPDATE tbl_library_books SET available_copies = LEAST(total_copies, available_copies + 1) WHERE id = ?", [(int)$lockedIssue['book_id']]);
                    }
                }
                $this->db->transComplete();
                $this->setFlash('success', "Loan {$issue['issue_no']} marked as {$form['resolution']}.");
                return redirect()->to(site_url('library/issues'));
            }
        }

        return view('library/return', [
            'pageTitle' => 'Check In Book: ' . $issue['issue_no'],
            'pageSubtitle' => $issue['book_title'] . ' · Borrowed by ' . ($issue['borrower_type'] === 'Faculty' ? ($issue['faculty_name'] ?? 'Faculty') : ($issue['student_name'] ?? 'Student')),
            'issue' => $issue,
            'daysLate' => $daysLate,
            'form' => $form,
            'error' => $error,
        ]);
    }
}
