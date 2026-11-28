<?php

namespace App\Controllers;

use App\Libraries\RbacService;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    /** @var list<string> */
    protected $helpers = ['erp', 'url', 'form'];

    protected $db;
    protected $session;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->db = Database::connect();
        $this->session = service('session');
    }

    protected function setFlash(string $type, string $message): void
    {
        $this->session->setFlashdata('erp_flash', ['type' => $type, 'message' => $message]);
    }

    protected function denyAccess(string $permissionName, ?string $customMessage = null): ResponseInterface
    {
        $homeUrl = RbacService::isStudentSession() ? site_url('student') : site_url('/');
        return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403', [
            'permissionName' => $permissionName,
            'homeUrl' => $homeUrl,
            'customMessage' => $customMessage,
        ]));
    }

    protected function getStudentRow(): array
    {
        $stuId = (int)$this->session->get('student_id');
        return $this->db->table('tbl_students s')
            ->select('s.*, d.departmentname, d.department_code, c.coursename, c.course_code, c.total_semesters, c.fee')
            ->join('tbl_department d', 's.department_id = d.id')
            ->join('tbl_course c', 's.course_id = c.id')
            ->where('s.id', $stuId)
            ->where('s.status', 'Active')
            ->where('s.portal_enabled', 1)
            ->limit(1)
            ->get()
            ->getRowArray() ?? [];
    }
}
