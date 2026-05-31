<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\ProjectExportPdf;
use App\Models\ArchitectModel;
use App\Models\InternetContractTypeModel;
use App\Models\MarcaModel;
use App\Models\MxEstadoModel;
use App\Models\ProjectModel;
use App\Models\RackTypeModel;
use App\Models\SiteManagerModel;
use CodeIgniter\HTTP\ResponseInterface;

class ProjectsController extends BaseController
{
    public function index(): string
    {
        $uid  = $this->authUserId();
        $role = is_array($this->auth) ? (string) ($this->auth['role'] ?? '') : '';

        $projects = model(ProjectModel::class)->forUser((int) $uid, $role);

        $data = [
            'title'    => 'Proyectos',
            'projects' => $projects,
        ];

        if ($role === 'visor') {
            $grouped     = ProjectModel::groupByStateThenCity($projects);
            $stateFilter = trim((string) $this->request->getGet('state'));
            $cityFilter  = trim((string) $this->request->getGet('city'));
            if ($stateFilter !== '' || $cityFilter !== '') {
                $valid = false;
                foreach ($grouped as $b) {
                    if ($stateFilter !== '' && strcasecmp((string) ($b['state'] ?? ''), $stateFilter) !== 0) {
                        continue;
                    }
                    foreach ($b['cities'] ?? [] as $cb) {
                        if ($cityFilter === '') {
                            $valid = true;
                            break 2;
                        }
                        if (strcasecmp((string) ($cb['city'] ?? ''), $cityFilter) === 0) {
                            $valid = true;
                            break 2;
                        }
                    }
                }
                if (! $valid) {
                    $stateFilter = '';
                    $cityFilter  = '';
                }
            }
            $data['projects_grouped']   = $grouped;
            $data['visor_state_filter'] = $stateFilter;
            $data['visor_city_filter']  = $cityFilter;
        }

        return $this->viewWithLayout('projects/index', $data);
    }

    public function createForm(): string|ResponseInterface
    {
        if (! $this->isAdmin()) {
            return redirect()->to(site_url('projects'))->with('error', 'Solo administradores pueden crear proyectos.');
        }

        return $this->viewWithLayout('projects/form', [
            'title'          => 'Nuevo proyecto',
            'project'        => null,
            'architects'     => model(ArchitectModel::class)->forSelect(),
            'site_managers'  => model(SiteManagerModel::class)->forSelect(),
            'mx_states'      => model(MxEstadoModel::class)->forSelect(),
            'marcas'         => model(MarcaModel::class)->forSelect(),
        ]);
    }

    public function store(): ResponseInterface
    {
        if (! $this->isAdmin()) {
            return redirect()->to(site_url('projects'))->with('error', 'Sin permisos.');
        }

        $rules = [
            'marca_id'          => 'required|integer|greater_than[0]',
            'city'              => 'required|min_length[2]|max_length[120]',
            'state_id'          => 'required|integer|greater_than[0]',
            'architect_id'      => 'required|integer|greater_than[0]',
            'site_manager_id'   => 'required|integer|greater_than[0]',
            'start_date'        => 'required|valid_date[Y-m-d]',
            'end_date'          => 'required|valid_date[Y-m-d]',
            'description'       => 'permit_empty|max_length[5000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $start = $this->request->getPost('start_date');
        $end   = $this->request->getPost('end_date');

        if (is_string($start) && is_string($end) && strtotime($start) > strtotime($end)) {
            return redirect()->back()->withInput()->with('errors', [
                'end_date' => 'La fecha de entrega debe ser igual o posterior a la fecha de inicio.',
            ]);
        }

        $architectId = (int) $this->request->getPost('architect_id');
        $managerId   = (int) $this->request->getPost('site_manager_id');

        $archRow = model(ArchitectModel::class)->find($architectId);
        $mgrRow  = model(SiteManagerModel::class)->find($managerId);

        if (
            $archRow === null || empty($archRow['active'])
            || $mgrRow === null || empty($mgrRow['active'])
        ) {
            return redirect()->back()->withInput()->with('errors', [
                'architect_id' => 'Selecciona un arquitecto y un responsable válidos y activos (Configuración).',
            ]);
        }

        $stateId = (int) $this->request->getPost('state_id');
        $estRow  = model(MxEstadoModel::class)->find($stateId);

        if ($estRow === null) {
            return redirect()->back()->withInput()->with('errors', [
                'state_id' => 'Selecciona una entidad federativa válida.',
            ]);
        }

        $marcaId = (int) $this->request->getPost('marca_id');
        $marRow  = model(MarcaModel::class)->find($marcaId);

        if ($marRow === null || empty($marRow['active'])) {
            return redirect()->back()->withInput()->with('errors', [
                'marca_id' => 'Selecciona una marca válida y activa (Configuración → Marcas).',
            ]);
        }

        $projects = model(ProjectModel::class);
        $projects->insert([
            'name'               => (string) $marRow['name'],
            'marca_id'           => $marcaId,
            'city'               => $this->request->getPost('city'),
            'state'              => (string) $estRow['name'],
            'architect_id'       => $architectId,
            'architect_name'     => (string) $archRow['name'],
            'site_manager_id'    => $managerId,
            'site_manager_name'  => (string) $mgrRow['name'],
            'start_date'         => $start,
            'end_date'           => $end,
            'description'        => $this->request->getPost('description'),
            'status'             => ProjectModel::STATUS_EJECUCION,
            'progress_percent'   => 0,
        ]);

        $newId = (int) $projects->getInsertID();

        if ($this->isAdmin() && $newId > 0) {
            session()->remove('admin_skip_project_autoselect');
            session()->set('admin_selected_project_id', $newId);
        }

        return redirect()->to(site_url('projects/' . $newId))->with('message', 'Proyecto creado.');
    }

    public function show(int $id): string|ResponseInterface
    {
        $projects = model(ProjectModel::class);
        $deny = $this->authorizeProject($projects, $id);

        if ($deny !== null) {
            return $deny;
        }

        $project = $projects->find($id);

        if ($project === null) {
            return redirect()->to(site_url('projects'))->with('error', 'Proyecto no encontrado.');
        }

        $this->syncAdminProjectSelection($id);

        $rackTypesCatalog = model(RackTypeModel::class)->where('active', 1)->orderBy('name', 'ASC')->findAll();

        $mxStates = model(MxEstadoModel::class)->forSelect();
        $stateId  = 0;
        $stateNm  = (string) ($project['state'] ?? '');
        foreach ($mxStates as $st) {
            if (($st['name'] ?? '') === $stateNm) {
                $stateId = (int) ($st['id'] ?? 0);
                break;
            }
        }

        $internetContractTypesCatalog = model(InternetContractTypeModel::class)
            ->where('active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        $currentContractTypeId = (int) ($project['internet_contract_type_id'] ?? 0);
        if ($currentContractTypeId > 0) {
            $haveCurrent = false;
            foreach ($internetContractTypesCatalog as $row) {
                if ((int) ($row['id'] ?? 0) === $currentContractTypeId) {
                    $haveCurrent = true;
                    break;
                }
            }
            if (! $haveCurrent) {
                $ghost = model(InternetContractTypeModel::class)->find($currentContractTypeId);
                if ($ghost !== null) {
                    $internetContractTypesCatalog[] = $ghost;
                }
            }
        }

        $internetContractTypeName = '';
        if ($currentContractTypeId > 0) {
            $tnRow = model(InternetContractTypeModel::class)->find($currentContractTypeId);
            if ($tnRow !== null) {
                $internetContractTypeName = (string) ($tnRow['name'] ?? '');
            }
        }

        return $this->viewWithLayout('projects/show', array_merge(
            [
                'title'                        => $project['name'],
                'project'                      => $project,
                'rackTypesCatalog'             => $rackTypesCatalog,
                'mxStates'                     => $mxStates,
                'projectStateId'               => $stateId,
                'architects'                   => model(ArchitectModel::class)->forSelect(),
                'site_managers'                => model(SiteManagerModel::class)->forSelect(),
                'internetContractTypesCatalog' => $internetContractTypesCatalog,
                'internetContractTypeName'     => $internetContractTypeName,
            ],
            $this->buildDashboardChartData()
        ));
    }

    public function updateDetails(int $id): ResponseInterface
    {
        if (! $this->isAdmin()) {
            return redirect()->to(site_url('projects/' . $id))->with('error', 'Solo administradores pueden actualizar el proyecto.');
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $id);

        if ($deny !== null) {
            return $deny;
        }

        $rules = [
            'city'            => 'required|min_length[2]|max_length[120]',
            'state_id'        => 'required|integer|greater_than[0]',
            'architect_id'    => 'required|integer|greater_than[0]',
            'site_manager_id' => 'required|integer|greater_than[0]',
            'start_date'      => 'required|valid_date[Y-m-d]',
            'end_date'        => 'required|valid_date[Y-m-d]',
            'description'     => 'permit_empty|max_length[5000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('projects/' . $id))->withInput()->with('errors', $this->validator->getErrors());
        }

        $start = $this->request->getPost('start_date');
        $end   = $this->request->getPost('end_date');

        if (is_string($start) && is_string($end) && strtotime($start) > strtotime($end)) {
            return redirect()->to(site_url('projects/' . $id))->withInput()->with('errors', [
                'end_date' => 'La fecha de entrega debe ser igual o posterior a la fecha de inicio.',
            ]);
        }

        $architectId = (int) $this->request->getPost('architect_id');
        $managerId   = (int) $this->request->getPost('site_manager_id');

        $archRow = model(ArchitectModel::class)->find($architectId);
        $mgrRow  = model(SiteManagerModel::class)->find($managerId);

        if (
            $archRow === null || empty($archRow['active'])
            || $mgrRow === null || empty($mgrRow['active'])
        ) {
            return redirect()->to(site_url('projects/' . $id))->withInput()->with('errors', [
                'architect_id' => 'Selecciona un arquitecto y un responsable válidos y activos (Configuración).',
            ]);
        }

        $stateId = (int) $this->request->getPost('state_id');
        $estRow  = model(MxEstadoModel::class)->find($stateId);

        if ($estRow === null) {
            return redirect()->to(site_url('projects/' . $id))->withInput()->with('errors', [
                'state_id' => 'Selecciona una entidad federativa válida.',
            ]);
        }

        $projects->update($id, [
            'city'              => $this->request->getPost('city'),
            'state'             => (string) $estRow['name'],
            'architect_id'      => $architectId,
            'architect_name'    => (string) $archRow['name'],
            'site_manager_id'   => $managerId,
            'site_manager_name' => (string) $mgrRow['name'],
            'start_date'        => $start,
            'end_date'          => $end,
            'description'       => $this->request->getPost('description'),
        ]);

        return redirect()->to(site_url('projects/' . $id))->with('message', 'Proyecto actualizado.');
    }

    public function updateAvance(int $id): ResponseInterface
    {
        if (! $this->isAdmin()) {
            return redirect()->to(site_url('projects/' . $id))->with('error', 'Solo administradores pueden actualizar estos datos.');
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $id);

        if ($deny !== null) {
            return $deny;
        }

        $rules = [
            'rack_type_id'     => 'permit_empty|integer',
            'energia_regulada' => 'permit_empty|in_list[1,2,3]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('projects/' . $id))->withInput()->with('errors', $this->validator->getErrors());
        }

        $rackPost = $this->request->getPost('rack_type_id');
        $rackId   = ($rackPost === '' || $rackPost === null) ? 0 : (int) $rackPost;
        if ($rackId > 0 && model(RackTypeModel::class)->find($rackId) === null) {
            return redirect()->to(site_url('projects/' . $id))->withInput()->with('errors', [
                'rack_type_id' => 'Selecciona un tipo de rack válido.',
            ]);
        }

        $enPost = $this->request->getPost('energia_regulada');
        $enId   = ($enPost === '' || $enPost === null) ? null : (int) $enPost;

        $projects->update($id, [
            'rack_type_id'     => $rackId > 0 ? $rackId : null,
            'energia_regulada' => $enId,
        ]);

        return redirect()->to(site_url('projects/' . $id))->with('message', 'Rack / Energia Regulada actualizados.');
    }

    public function updateInternet(int $id): ResponseInterface
    {
        if (! $this->isAdmin()) {
            return redirect()->to(site_url('projects/' . $id))->with('error', 'Solo administradores pueden actualizar estos datos.');
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $id);

        if ($deny !== null) {
            return $deny;
        }

        $rules = [
            'internet_contrato'             => 'permit_empty|max_length[255]',
            'internet_contract_type_id'     => 'permit_empty|integer',
            'internet_fecha_corte'          => 'permit_empty|valid_date[Y-m-d]',
            'internet_ssid'           => 'permit_empty|max_length[128]',
            'internet_clave'          => 'permit_empty|max_length[255]',
            'internet_ip'             => 'permit_empty|max_length[45]',
            'internet_submascara'     => 'permit_empty|max_length[45]',
            'internet_gateway'        => 'permit_empty|max_length[45]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('projects/' . $id))->withInput()->with('errors', $this->validator->getErrors());
        }

        $trimOrNull = static function ($v): ?string {
            if ($v === null) {
                return null;
            }
            $s = trim((string) $v);

            return $s === '' ? null : $s;
        };

        $tipoPost = $this->request->getPost('internet_contract_type_id');
        $tipoId   = ($tipoPost === '' || $tipoPost === null) ? 0 : (int) $tipoPost;
        if ($tipoId > 0) {
            $tipoRow = model(InternetContractTypeModel::class)->find($tipoId);
            if ($tipoRow === null || (int) ($tipoRow['active'] ?? 0) !== 1) {
                return redirect()->to(site_url('projects/' . $id))->withInput()->with('errors', [
                    'internet_contract_type_id' => 'Selecciona un tipo de contrato válido y activo (Configuración → Tipos de contratos de internet).',
                ]);
            }
        }

        $fechaPost = $this->request->getPost('internet_fecha_corte');
        $fecha     = ($fechaPost === '' || $fechaPost === null) ? null : (string) $fechaPost;

        $payload = [
            'internet_contrato'           => $trimOrNull($this->request->getPost('internet_contrato')),
            'internet_contract_type_id'   => $tipoId > 0 ? $tipoId : null,
            'internet_fecha_corte'        => $fecha,
            'internet_ssid'          => $trimOrNull($this->request->getPost('internet_ssid')),
            'internet_ip'            => $trimOrNull($this->request->getPost('internet_ip')),
            'internet_submascara'    => $trimOrNull($this->request->getPost('internet_submascara')),
            'internet_gateway'       => $trimOrNull($this->request->getPost('internet_gateway')),
        ];

        $clave = $this->request->getPost('internet_clave');
        if (is_string($clave) && trim($clave) !== '') {
            $payload['internet_clave'] = trim($clave);
        }

        $projects->update($id, $payload);

        return redirect()->to(site_url('projects/' . $id))->with('message', 'Datos de Internet actualizados.');
    }

    public function impresion(int $id): string|ResponseInterface
    {
        if ($this->isInstalador()) {
            return redirect()->to(site_url('projects/' . $id))->with('error', 'El instalador no tiene acceso a Impresión.');
        }

        $projects = model(ProjectModel::class);
        $deny      = $this->authorizeProject($projects, $id);

        if ($deny !== null) {
            return $deny;
        }

        $project = $projects->find($id);

        if ($project === null) {
            return redirect()->to(site_url('projects'))->with('error', 'Proyecto no encontrado.');
        }

        $this->syncAdminProjectSelection($id);

        return $this->viewWithLayout('projects/impresion', [
            'title'   => 'Impresión — ' . $project['name'],
            'project' => $project,
        ]);
    }

    public function impresionPdf(int $id): ResponseInterface
    {
        $projects = model(ProjectModel::class);
        $deny      = $this->authorizeProject($projects, $id);

        if ($deny !== null) {
            return $deny;
        }

        $project = $projects->find($id);

        if ($project === null) {
            return redirect()->to(site_url('projects'))->with('error', 'Proyecto no encontrado.');
        }

        try {
            $binary = (new ProjectExportPdf())->generate($project);
        } catch (\Throwable $e) {
            log_message('error', 'PDF proyecto ' . $id . ': ' . $e->getMessage());

            return redirect()->to(site_url('projects/' . $id . '/impresion'))->with('error', 'No se pudo generar el PDF. Revisa los registros del servidor.');
        }

        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', trim((string) ($project['name'] ?? 'proyecto')));
        $slug = trim((string) $slug, '-') ?: 'proyecto';
        $fn    = 'obra-' . $slug . '-' . $id . '.pdf';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $fn . '"')
            ->setBody($binary);
    }
}
