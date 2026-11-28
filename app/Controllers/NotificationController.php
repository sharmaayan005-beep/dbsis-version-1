<?php

namespace App\Controllers;

use App\Libraries\NotificationService;

class NotificationController extends BaseController
{
    public function index()
    {
        $category = trim((string)$this->request->getGet('category'));
        $readFilter = trim((string)$this->request->getGet('status'));
        if (!in_array($readFilter, ['all', 'unread', 'read'], true)) {
            $readFilter = 'all';
        }
        $page = max(1, (int)($this->request->getGet('page') ?? 1));
        $perPage = 15;
        $offset = ($page - 1) * $perPage;

        $data = NotificationService::getVisible($category, $readFilter, $perPage, $offset);
        return view('notifications/index', [
            'pageTitle' => 'Notifications Center',
            'pageSubtitle' => 'Alerts for newly published notices and updates.',
            'notifications' => $data['rows'],
            'totalRows' => $data['total'],
            'unreadCount' => $data['unread'],
            'totalPages' => max(1, (int)ceil($data['total'] / $perPage)),
            'category' => $category,
            'readFilter' => $readFilter,
            'page' => $page,
        ]);
    }

    public function handlePost()
    {
        $action = (string)$this->request->getPost('action');
        if ($action === 'mark_all') {
            NotificationService::markAllRead();
            $this->setFlash('success', 'All visible notifications marked as read.');
            return redirect()->to(site_url('notifications'));
        }
        if ($action === 'mark_one') {
            $nid = (int)$this->request->getPost('notification_id');
            if ($nid > 0) {
                NotificationService::markRead($nid);
                $this->setFlash('success', 'Notification marked as read.');
            }
        }
        return redirect()->to(site_url('notifications'));
    }
}
