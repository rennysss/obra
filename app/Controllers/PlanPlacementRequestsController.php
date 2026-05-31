<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\NotificationModel;
use App\Models\PlanPlacementChangeRequestModel;
use App\Models\PlanPlacementModel;
use App\Models\ProjectModel;
use CodeIgniter\HTTP\ResponseInterface;

class PlanPlacementRequestsController extends BaseController
{
    public function store(int $projectId): ResponseInterface
    {
        if (! $this->isInstalador()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Sin permiso.']);
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);
        if ($deny !== null) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Sin acceso al proyecto.']);
        }

        $placementId = (int) $this->request->getPost('placement_id');
        $newX          = (float) $this->request->getPost('new_pos_x');
        $newY          = (float) $this->request->getPost('new_pos_y');
        $note          = trim((string) $this->request->getPost('note'));
        $note          = $note !== '' ? mb_substr($note, 0, 500) : null;

        $placements = model(PlanPlacementModel::class);
        $row        = $placements->where('project_id', $projectId)->find($placementId);
        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'Equipo no encontrado en el plano.']);
        }

        $itemType = (string) ($row['item_type'] ?? '');
        if (! in_array($itemType, PlanPlacementChangeRequestModel::movableItemTypes(), true)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Solo se pueden solicitar cambios de posición de equipos.']);
        }

        $oldX = (float) ($row['pos_x'] ?? 0);
        $oldY = (float) ($row['pos_y'] ?? 0);
        if (abs($oldX - $newX) < 0.01 && abs($oldY - $newY) < 0.01) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'La posición nueva es igual a la actual.']);
        }

        $reqModel = model(PlanPlacementChangeRequestModel::class);
        if ($reqModel->hasPendingForPlacement($placementId)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Ya hay una solicitud pendiente para este equipo.']);
        }

        $uid = (int) $this->authUserId();
        $reqModel->insert([
            'project_id'   => $projectId,
            'placement_id' => $placementId,
            'requester_id' => $uid,
            'old_pos_x'    => $oldX,
            'old_pos_y'    => $oldY,
            'new_pos_x'    => $newX,
            'new_pos_y'    => $newY,
            'note'         => $note,
            'status'       => PlanPlacementChangeRequestModel::STATUS_PENDING,
        ]);

        $requestId = (int) $reqModel->getInsertID();
        $label     = trim((string) ($row['label'] ?? 'Equipo'));
        $project   = $projects->find($projectId);
        $pname     = is_array($project) ? (string) ($project['name'] ?? 'Proyecto') : 'Proyecto';
        $reqName   = trim((string) ($this->auth['name'] ?? 'Instalador'));

        $link = site_url('projects/' . $projectId . '/plano?solicitud=' . $requestId);
        model(NotificationModel::class)->notifyAllAdmins(
            'placement_change_request',
            'Cambio de posición en plano',
            $reqName . ' solicita mover «' . $label . '» en ' . $pname . '.',
            $link,
            ['request_id' => $requestId, 'project_id' => $projectId],
        );

        return $this->response->setJSON([
            'ok'       => true,
            'message'  => 'Solicitud enviada. Un administrador debe autorizarla.',
            'request_id' => $requestId,
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function approve(int $projectId, int $requestId): ResponseInterface
    {
        if (! $this->isAdmin()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Solo administrador.']);
        }

        return $this->review($projectId, $requestId, PlanPlacementChangeRequestModel::STATUS_APPROVED);
    }

    public function reject(int $projectId, int $requestId): ResponseInterface
    {
        if (! $this->isAdmin()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Solo administrador.']);
        }

        return $this->review($projectId, $requestId, PlanPlacementChangeRequestModel::STATUS_REJECTED);
    }

    private function review(int $projectId, int $requestId, string $status): ResponseInterface
    {
        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);
        if ($deny !== null) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Sin acceso.']);
        }

        $reqModel = model(PlanPlacementChangeRequestModel::class);
        $req      = $reqModel->where('project_id', $projectId)->find($requestId);
        if ($req === null || ($req['status'] ?? '') !== PlanPlacementChangeRequestModel::STATUS_PENDING) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'Solicitud no encontrada o ya revisada.']);
        }

        $reviewerId = (int) $this->authUserId();
        $now        = date('Y-m-d H:i:s');

        if ($status === PlanPlacementChangeRequestModel::STATUS_APPROVED) {
            model(PlanPlacementModel::class)->update((int) $req['placement_id'], [
                'pos_x' => (float) $req['new_pos_x'],
                'pos_y' => (float) $req['new_pos_y'],
            ]);
        }

        $reqModel->update($requestId, [
            'status'      => $status,
            'reviewer_id' => $reviewerId,
            'reviewed_at' => $now,
        ]);

        $requesterId = (int) ($req['requester_id'] ?? 0);
        if ($requesterId > 0) {
            $msg = $status === PlanPlacementChangeRequestModel::STATUS_APPROVED
                ? 'Tu solicitud de cambio de posición fue autorizada.'
                : 'Tu solicitud de cambio de posición fue rechazada.';
            model(NotificationModel::class)->notifyUser(
                $requesterId,
                'placement_change_' . $status,
                $status === PlanPlacementChangeRequestModel::STATUS_APPROVED ? 'Cambio autorizado' : 'Cambio rechazado',
                $msg,
                site_url('projects/' . $projectId . '/plano'),
                ['request_id' => $requestId],
            );
        }

        return $this->response->setJSON([
            'ok'       => true,
            'status'   => $status,
            'csrfHash' => csrf_hash(),
        ]);
    }
}
