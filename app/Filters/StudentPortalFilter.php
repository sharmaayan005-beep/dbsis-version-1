<?php

namespace App\Filters;

use App\Libraries\RbacService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class StudentPortalFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!RbacService::isStudentSession()) {
            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/html/error_403', [
                    'permissionName' => 'student_portal',
                    'homeUrl' => site_url('/'),
                    'customMessage' => 'Please sign in with an active Student Portal account to access student self-service features.',
                ]));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
