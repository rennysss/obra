<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\NotificationModel;
use App\Models\PlanPlacementChangeRequestModel;
use CodeIgniter\HTTP\ResponseInterface;

class NotificationsController extends BaseController
{
    public function indexJson(): ResponseInterface
    {
        $uid = $this->authUserId();
        if ($uid === null) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false]);
        }

        $notifModel = model(NotificationModel::class);
        $items      = $notifModel->listForUser($uid, 40);

        $pendingRequests = [];
        if ($this->isAdmin()) {
            $pendingRequests = model(PlanPlacementChangeRequestModel::class)->pendingWithDetails(20);
        }

        return $this->response->setJSON([
            'ok'               => true,
            'unread'           => $notifModel->countUnread($uid),
            'notifications'    => $items,
            'pending_requests' => $pendingRequests,
            'csrfHash'         => csrf_hash(),
        ]);
    }

    public function markRead(int $id): ResponseInterface
    {
        $uid = $this->authUserId();
        if ($uid === null) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false]);
        }

        model(NotificationModel::class)->markRead($id, $uid);

        return $this->response->setJSON([
            'ok'       => true,
            'unread'   => model(NotificationModel::class)->countUnread($uid),
            'csrfHash' => csrf_hash(),
        ]);
    }
}
