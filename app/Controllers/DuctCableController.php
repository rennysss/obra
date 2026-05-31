<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\BarraModel;
use App\Models\DuctTypeModel;
use App\Models\EquipoModel;
use App\Models\MarcaModel;
use App\Models\PlanPlacementModel;
use App\Models\ProjectModel;
use App\Models\TraceRunModel;
use CodeIgniter\HTTP\ResponseInterface;

class DuctCableController extends BaseController
{
    private const KINDS = ['ducteria', 'cableado'];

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

        $runs = model(TraceRunModel::class)->where('project_id', $projectId)->orderBy('kind', 'ASC')->orderBy('name', 'ASC')->findAll();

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

        $equiposInstalacionCatalog = model(EquipoModel::class)
            ->where('active', 1)
            ->where('is_instalacion', 1)
            ->where('is_cctv', 0)
            ->orderBy('name', 'ASC')
            ->findAll();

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
            'title'                      => 'Ductería — ' . $project['name'],
            'project'                    => $project,
            'placements'                 => $placements,
            'planBarBrand'               => $planBarBrand,
            'planBarCity'                => $planBarCity,
            'barrasCatalog'              => $barrasCatalog,
            'equiposCatalog'             => $equiposCatalog,
            'repetidoresCatalog'         => $repetidoresCatalog,
            'equiposInstalacionCatalog'  => $equiposInstalacionCatalog,
            'equiposCctvCatalog'         => $equiposCctvCatalog,
            'materialDucteriaCatalog'    => $materialDucteriaCatalog,
            'ductStudioMode'             => true,
            'ductRunsForTable'           => $runs,
            'planEditorReadOnly'         => ! $this->canEditPlanCanvas(),
        ]);
    }

    public function store(int $projectId): ResponseInterface
    {
        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        $kind = (string) $this->request->getPost('kind');

        if (! in_array($kind, self::KINDS, true)) {
            return redirect()->back()->with('error', 'Tipo inválido.');
        }

        $rules = [
            'name'             => 'required|min_length[2]|max_length[191]',
            'color_hex'        => 'permit_empty|max_length[7]',
            'progress_percent' => 'permit_empty|integer|greater_than_equal_to[0]|less_than_equal_to[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $color = (string) $this->request->getPost('color_hex');
        if ($color === '') {
            $color = $kind === 'ducteria' ? '#F97316' : '#3B82F6';
        }

        model(TraceRunModel::class)->insert([
            'project_id'       => $projectId,
            'kind'             => $kind,
            'name'             => $this->request->getPost('name'),
            'color_hex'        => $color,
            'progress_percent' => (int) ($this->request->getPost('progress_percent') ?? 0),
            'points_json'      => null,
        ]);

        return redirect()->back()->with('message', 'Trazo registrado.');
    }

    public function update(int $projectId, int $runId): ResponseInterface
    {
        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        $runs = model(TraceRunModel::class);
        $row  = $runs->find($runId);

        if ($row === null || (int) $row['project_id'] !== $projectId) {
            return redirect()->back()->with('error', 'Registro no encontrado.');
        }

        $rules = [
            'name'             => 'permit_empty|min_length[2]|max_length[191]',
            'color_hex'        => 'permit_empty|max_length[7]',
            'progress_percent' => 'permit_empty|integer|greater_than_equal_to[0]|less_than_equal_to[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [];

        if ($this->request->getPost('name') !== null && $this->request->getPost('name') !== '') {
            $data['name'] = $this->request->getPost('name');
        }

        if ($this->request->getPost('color_hex') !== null && $this->request->getPost('color_hex') !== '') {
            $data['color_hex'] = $this->request->getPost('color_hex');
        }

        if ($this->request->getPost('progress_percent') !== null && $this->request->getPost('progress_percent') !== '') {
            $data['progress_percent'] = (int) $this->request->getPost('progress_percent');
        }

        if ($data !== []) {
            $runs->update($runId, $data);
        }

        return redirect()->back()->with('message', 'Avance actualizado.');
    }

    public function delete(int $projectId, int $runId): ResponseInterface
    {
        if (! $this->isAdmin()) {
            return redirect()->back()->with('error', 'Solo un administrador puede eliminar trazos.');
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        $runs = model(TraceRunModel::class);
        $row  = $runs->find($runId);

        if ($row === null || (int) $row['project_id'] !== $projectId) {
            return redirect()->back()->with('error', 'Registro no encontrado.');
        }

        $runs->delete($runId);

        return redirect()->back()->with('message', 'Registro eliminado.');
    }
}
