<?php

namespace App\Filters;

use App\Libraries\RbacService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (empty($arguments)) {
            return;
        }

        // Supports comma-separated or pipe-separated OR logic across arguments
        $perms = [];
        foreach ($arguments as $arg) {
            foreach (explode('|', (string)$arg) as $p) {
                if (trim($p) !== '') {
                    $perms[] = trim($p);
                }
            }
        }

        foreach ($perms as $p) {
            if (RbacService::hasPermission($p)) {
                return;
            }
        }

        $homeUrl = RbacService::isStudentSession() ? site_url('student') : site_url('/');
        return service('response')
            ->setStatusCode(403)
            ->setBody(view('errors/html/error_403', [
                'permissionName' => implode(' / ', $perms),
                'homeUrl' => $homeUrl,
                'customMessage' => null,
            ]));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
