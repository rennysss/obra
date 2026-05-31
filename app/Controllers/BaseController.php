<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ProjectModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    /** @var array<string, mixed>|null */
    protected ?array $auth = null;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        $this->helpers = ['form', 'url'];

        parent::initController($request, $response, $logger);

        $this->auth = session()->get('auth');
        if (is_array($this->auth) && isset($this->auth['role'])) {
            $normalizedRole = strtolower(trim((string) $this->auth['role']));
            if ($normalizedRole !== (string) ($this->auth['role'] ?? '')) {
                $this->auth['role'] = $normalizedRole;
                session()->set('auth', $this->auth);
            }
        }
    }

    protected function authRoleKey(): string
    {
        if (! is_array($this->auth)) {
            return '';
        }

        return strtolower(trim((string) ($this->auth['role'] ?? '')));
    }

    protected function isAdmin(): bool
    {
        return $this->authRoleKey() === 'admin';
    }

    protected function isVisor(): bool
    {
        return $this->authRoleKey() === 'visor';
    }

    protected function isInstalador(): bool
    {
        return $this->authRoleKey() === 'instalador';
    }

    /** Misma interfaz lateral que administrador (proyecto + módulos). */
    protected function usesAdminShell(): bool
    {
        return $this->isAdmin() || $this->isInstalador();
    }

    /** Puede editar el lienzo del plano (admin o ductería/cableado del instalador). */
    protected function canEditPlanCanvas(): bool
    {
        return $this->isAdmin() || $this->isInstalador();
    }

    /** Puede colocar, mover o quitar equipos en el rack del proyecto. */
    protected function canManageRack(): bool
    {
        return $this->isAdmin();
    }

    protected function authUserId(): ?int
    {
        if (! is_array($this->auth)) {
            return null;
        }

        return isset($this->auth['id']) ? (int) $this->auth['id'] : null;
    }

    protected function authorizeProject(ProjectModel $projects, int $projectId): ?ResponseInterface
    {
        $uid  = $this->authUserId();
        $role = $this->authRoleKey();

        if ($uid === null || $role === '') {
            return redirect()->to(site_url('login'));
        }

        if (! $projects->userHasAccess($projectId, $uid, $role)) {
            return redirect()->to(site_url('projects'))->with('error', 'No tienes acceso a este proyecto.');
        }

        return null;
    }

    /** Guarda el proyecto activo en sesión (admin / instalador, para sidebar). */
    protected function syncAdminProjectSelection(int $projectId): void
    {
        if (! $this->usesAdminShell() || $projectId < 1) {
            return;
        }

        session()->remove('admin_skip_project_autoselect');
        session()->set('admin_selected_project_id', $projectId);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function viewWithLayout(string $view, array $data = []): string
    {
        $base = ['auth' => $this->auth];
        if ($this->usesAdminShell()) {
            $role = $this->adminLayoutData();
        } elseif ($this->isVisor()) {
            $uid = (int) $this->authUserId();
            $role = [
                'layout'                => 'layouts/visor',
                'visor_projects_select' => model(ProjectModel::class)->forUser($uid, 'visor'),
            ];
        } else {
            $role = ['layout' => 'layouts/main'];
        }
        $merged = array_merge($base, $role, $data);

        if (! isset($merged['title'])) {
            $merged['title'] = 'Obra';
        }

        return view($view, $merged);
    }

    /**
     * @return array<string, mixed>
     */
    protected function adminLayoutData(): array
    {
        $roleKey  = $this->authRoleKey() !== '' ? $this->authRoleKey() : 'colaborador';
        $projects = model(ProjectModel::class)->forUser((int) $this->authUserId(), $roleKey);
        $selected  = (int) (session()->get('admin_selected_project_id') ?? 0);
        $skipAuto   = (bool) session()->get('admin_skip_project_autoselect');

        if ($selected < 1 && $projects !== [] && ! $skipAuto) {
            $selected = (int) $projects[0]['id'];
            session()->set('admin_selected_project_id', $selected);
        }

        return [
            'layout'                  => 'layouts/admin',
            'admin_projects'          => $projects,
            'admin_selected_project_id' => $selected,
            'shell_is_instalador'     => $this->isInstalador(),
        ];
    }

    /** Petición AJAX/fetch para alta de catálogo en modal (header enviado desde el cliente). */
    protected function wantsConfigCreateModal(): bool
    {
        return $this->request->getHeaderLine('X-Obra-Modal') === '1';
    }

    /** Respuesta JSON cuando falla la validación en modal (HTML del formulario corregido). */
    protected function respondCatalogCreateValidation(string $html): ResponseInterface
    {
        return $this->response->setStatusCode(422)->setJSON([
            'ok'   => false,
            'html' => $html,
        ]);
    }

    /** Respuesta JSON cuando el alta en modal fue correcta (flash + recarga en cliente). */
    protected function respondCatalogCreateSuccess(string $flashMessage): ResponseInterface
    {
        session()->setFlashdata('message', $flashMessage);

        return $this->response->setJSON(['ok' => true]);
    }

    /** Respuesta JSON cuando borrar catálogo desde modal/JS fue correcta (flash + recarga en cliente). */
    protected function respondCatalogDeleteSuccess(string $flashMessage): ResponseInterface
    {
        session()->setFlashdata('message', $flashMessage);

        return $this->response->setJSON(['ok' => true]);
    }

    /** Respuesta JSON cuando falla el borrado desde modal/JS. */
    protected function respondCatalogDeleteFailure(int $status, string $message): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'ok'      => false,
            'message' => $message,
        ]);
    }

    /**
     * Datos para gráficas del dashboard (avance en ejecución y estados).
     *
     * @return array{
     *     chart_ejecucion_labels: list<string>,
     *     chart_ejecucion_data: list<int>,
     *     chart_estado_labels: list<string>,
     *     chart_estado_data: list<int>,
     *     chart_estado_total: int
     * }
     */
    protected function buildDashboardChartData(): array
    {
        $uid  = (int) $this->authUserId();
        $role = $this->authRoleKey();
        $pm   = model(ProjectModel::class);

        $chartEjecucionLabels = [];
        $chartEjecucionData   = [];
        foreach ($pm->inExecutionForUser($uid, $role) as $p) {
            $chartEjecucionLabels[] = (string) ($p['name'] ?? '');
            $chartEjecucionData[]   = max(0, min(100, (int) ($p['progress_percent'] ?? 0)));
        }

        $chartEstadoLabels = [];
        $chartEstadoData   = [];
        $counts            = $pm->statusCountsForUser($uid, $role);
        foreach (ProjectModel::STATUS_LABELS as $code => $label) {
            $chartEstadoLabels[] = $label;
            $chartEstadoData[]   = (int) ($counts[$code] ?? 0);
        }

        return [
            'chart_ejecucion_labels' => $chartEjecucionLabels,
            'chart_ejecucion_data'   => $chartEjecucionData,
            'chart_estado_labels'    => $chartEstadoLabels,
            'chart_estado_data'      => $chartEstadoData,
            'chart_estado_total'     => array_sum($chartEstadoData),
        ];
    }
}
