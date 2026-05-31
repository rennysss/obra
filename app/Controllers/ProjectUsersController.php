<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ProjectModel;
use App\Models\ProjectUserModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class ProjectUsersController extends BaseController
{
    public function edit(int $projectId): string|ResponseInterface
    {
        if (! $this->isAdmin()) {
            return redirect()->to(site_url('projects/' . $projectId))->with('error', 'Sin permisos.');
        }

        $projects = model(ProjectModel::class);
        $project   = $projects->find($projectId);

        if ($project === null) {
            return redirect()->to(site_url('projects'))->with('error', 'Proyecto no encontrado.');
        }

        $this->syncAdminProjectSelection($projectId);

        $colabUsers = model(UserModel::class)
            ->whereIn('role', ['colaborador', 'instalador'])
            ->where('active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();
        $assigned   = model(ProjectUserModel::class)->userIdsForProject($projectId);

        return $this->viewWithLayout('projects/assign_users', [
            'title'      => 'Colaboradores — ' . $project['name'],
            'project'    => $project,
            'colabUsers' => $colabUsers,
            'assigned'   => $assigned,
        ]);
    }

    public function save(int $projectId): ResponseInterface
    {
        if (! $this->isAdmin()) {
            return redirect()->back()->with('error', 'Sin permisos.');
        }

        $projects = model(ProjectModel::class);

        if ($projects->find($projectId) === null) {
            return redirect()->to(site_url('projects'))->with('error', 'Proyecto no encontrado.');
        }

        $ids = $this->request->getPost('user_ids');

        if (! is_array($ids)) {
            $ids = [];
        }

        $ids = array_map('intval', $ids);

        $users  = model(UserModel::class);
        $assign = model(ProjectUserModel::class);

        $assign->where('project_id', $projectId)->delete();

        foreach ($ids as $uid) {
            if ($uid <= 0) {
                continue;
            }

            $u = $users->find($uid);

            $role = (string) ($u['role'] ?? '');
            if ($u === null || ! in_array($role, ['colaborador', 'instalador'], true)) {
                continue;
            }

            $assign->assign($projectId, $uid);
        }

        return redirect()->to(site_url('projects/' . $projectId))->with('message', 'Colaboradores actualizados.');
    }
}
