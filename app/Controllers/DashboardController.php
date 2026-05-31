<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ProjectModel;
use CodeIgniter\HTTP\ResponseInterface;

class DashboardController extends BaseController
{
    public function index(): string|ResponseInterface
    {
        $uid  = (int) $this->authUserId();
        $role = $this->authRoleKey();

        if ($this->isInstalador()) {
            $projects = model(ProjectModel::class)->forUser($uid, 'instalador');
            if ($projects === []) {
                return $this->viewWithLayout('dashboard/index', [
                    'title'                  => 'Dashboard',
                    'chart_ejecucion_labels' => [],
                    'chart_ejecucion_data'   => [],
                    'chart_estado_labels'    => array_values(ProjectModel::STATUS_LABELS),
                    'chart_estado_data'      => array_fill(0, count(ProjectModel::STATUS_LABELS), 0),
                    'chart_estado_total'     => 0,
                    'instalador_sin_proyectos' => true,
                ]);
            }
            $selected = (int) (session()->get('admin_selected_project_id') ?? 0);
            $pid      = $selected > 0 ? $selected : (int) ($projects[0]['id'] ?? 0);
            if ($pid > 0 && model(ProjectModel::class)->userHasAccess($pid, $uid, 'instalador')) {
                return redirect()->to(site_url('projects/' . $pid));
            }
        }

        return $this->viewWithLayout('dashboard/index', array_merge(
            ['title' => 'Dashboard'],
            $this->buildDashboardChartData()
        ));
    }
}
