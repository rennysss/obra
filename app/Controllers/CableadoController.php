<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\ObraCableadoProgress;
use App\Models\BarraModel;
use App\Models\DuctTypeModel;
use App\Models\EquipoModel;
use App\Models\MarcaModel;
use App\Models\PlanPlacementModel;
use App\Models\ProjectModel;
use CodeIgniter\HTTP\ResponseInterface;

class CableadoController extends BaseController
{
    public function index(int $projectId): string|ResponseInterface
    {
        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        $project = $projects->find($projectId);

        if ($project === null) {
            return redirect()->to(site_url('projects'))->with('error', 'Proyecto no encontrado.');
        }

        $this->syncAdminProjectSelection($projectId);

        $placements = model(PlanPlacementModel::class)->where('project_id', $projectId)->orderBy('id', 'ASC')->findAll();

        $marcaName = '';
        $marcaId   = (int) ($project['marca_id'] ?? 0);
        if ($marcaId > 0) {
            $marcaRow = model(MarcaModel::class)->find($marcaId);
            if ($marcaRow !== null) {
                $marcaName = trim((string) ($marcaRow['name'] ?? ''));
            }
        }

        $planBarBrand = $marcaName !== '' ? $marcaName : (string) ($project['name'] ?? '');
        $cityPart     = trim((string) ($project['city'] ?? ''));
        $statePart    = trim((string) ($project['state'] ?? ''));
        $locBits      = array_values(array_filter([$cityPart, $statePart], static fn (string $s): bool => $s !== ''));
        $planBarCity  = $locBits !== [] ? implode(', ', $locBits) : '';

        $barrasCatalog = model(BarraModel::class)
            ->where('active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        $allEquipos = model(EquipoModel::class)
            ->where('active', 1)
            ->where('is_instalacion', 0)
            ->where('is_cctv', 0)
            ->orderBy('name', 'ASC')
            ->findAll();
        $equiposCatalog     = [];
        $repetidoresCatalog = [];
        foreach ($allEquipos as $eq) {
            if ((int) ($eq['is_repetidor'] ?? 0) === 1) {
                $repetidoresCatalog[] = $eq;
            } else {
                $equiposCatalog[] = $eq;
            }
        }

        $equiposCctvCatalog = model(EquipoModel::class)
            ->where('active', 1)
            ->where('is_cctv', 1)
            ->where('is_instalacion', 0)
            ->where('is_repetidor', 0)
            ->orderBy('name', 'ASC')
            ->findAll();

        $materialDucteriaCatalog = model(DuctTypeModel::class)
            ->where('active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        return $this->viewWithLayout('floorplan/show', [
            'title'                     => 'Avance — ' . $project['name'],
            'project'                   => $project,
            'placements'                => $placements,
            'planBarBrand'              => $planBarBrand,
            'planBarCity'               => $planBarCity,
            'barrasCatalog'             => $barrasCatalog,
            'equiposCatalog'            => $equiposCatalog,
            'repetidoresCatalog'        => $repetidoresCatalog,
            'equiposCctvCatalog'        => $equiposCctvCatalog,
            'equiposInstalacionCatalog' => [],
            'materialDucteriaCatalog'  => $materialDucteriaCatalog,
            'cableadoStudioMode'        => true,
            'planEditorReadOnly'        => ! $this->canEditPlanCanvas(),
            'planCableadoVisorReadOnly' => $this->isVisor(),
        ]);
    }

    public function saveProgress(int $projectId): ResponseInterface
    {
        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        if (! $this->request->is('post')) {
            return $this->response->setStatusCode(405)->setJSON(['ok' => false, 'error' => 'Método no permitido.']);
        }

        $project = $projects->find($projectId);

        if ($project === null) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'Proyecto no encontrado.']);
        }

        if ($this->isVisor()) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'    => false,
                'error' => 'El avance de cableado solo lo pueden guardar usuarios con permiso de edición.',
            ]);
        }

        // El porcentaje se deriva siempre de las colocaciones (marcado cableado_done en meta).
        $progressPercent = ObraCableadoProgress::syncProjectProgressPercent($projectId);

        return $this->response->setJSON([
            'ok'                => true,
            'progress_percent'  => $progressPercent,
            'csrfHash'          => csrf_hash(),
        ]);
    }
}
