<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\EquipoModel;
use App\Models\MarcaModel;
use App\Models\ProjectModel;
use App\Models\RackItemModel;
use App\Models\RackTypeModel;
use CodeIgniter\HTTP\ResponseInterface;

class RackController extends BaseController
{
    /**
     * @return array{type: array<string, mixed>, units: int, title: string}|null
     */
    private function rackSpecFromProject(array $project): ?array
    {
        $rackTypeId = (int) ($project['rack_type_id'] ?? 0);
        if ($rackTypeId < 1) {
            return null;
        }
        $rackType = model(RackTypeModel::class)->find($rackTypeId);
        if ($rackType === null) {
            return null;
        }
        $units = (int) ($rackType['unit_count'] ?? 0);
        if ($units < 1) {
            return null;
        }

        return [
            'type'  => $rackType,
            'units' => $units,
            'title' => trim((string) ($rackType['name'] ?? '')),
        ];
    }

    /**
     * Rango [U inferior, U superior] inclusive (EIA: número mayor = más arriba en el rack).
     *
     * @return array{0: int, 1: int}|null
     */
    private function rackItemURange(array $row, int $rackUnits): ?array
    {
        $top = (int) ($row['u_position'] ?? 0);
        if ($top < 1 || $top > $rackUnits) {
            return null;
        }
        $h      = max(1, (int) ($row['u_height'] ?? 1));
        $bottom = $top - $h + 1;
        if ($bottom < 1) {
            return null;
        }

        return [$bottom, $top];
    }

    private function rackRangesOverlap(int $aLow, int $aHigh, int $bLow, int $bHigh): bool
    {
        return ! ($aHigh < $bLow || $bHigh < $aLow);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function collectEnrichedRackItems(int $projectId, int $rackUnits, bool $editable = true): array
    {
        if ($rackUnits < 1) {
            return [];
        }
        $rows = model(RackItemModel::class)
            ->where('project_id', $projectId)
            ->orderBy('u_position', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
        $equipoIds = [];
        foreach ($rows as $r) {
            $e = (int) ($r['equipo_id'] ?? 0);
            if ($e > 0) {
                $equipoIds[] = $e;
            }
        }
        $equipoIds = array_values(array_unique($equipoIds));
        $equipoById = [];
        if ($equipoIds !== []) {
            foreach (model(EquipoModel::class)->whereIn('id', $equipoIds)->findAll() as $eqRow) {
                $equipoById[(int) ($eqRow['id'] ?? 0)] = $eqRow;
            }
        }
        $rackItems = [];
        foreach ($rows as $row) {
            $iid = (int) ($row['id'] ?? 0);
            if ($iid < 1) {
                continue;
            }
            $eid = (int) ($row['equipo_id'] ?? 0);
            if ($eid > 0 && isset($equipoById[$eid])) {
                $row['equipo_icon_svg'] = trim((string) ($equipoById[$eid]['icon_svg'] ?? ''));
            } else {
                $row['equipo_icon_svg'] = '';
            }
            if ($editable) {
                $row['delete_url'] = site_url('projects/' . $projectId . '/rack/delete/' . $iid);
                $row['resize_url'] = site_url('projects/' . $projectId . '/rack/item/' . $iid . '/height');
            } else {
                $row['delete_url'] = '';
                $row['resize_url'] = '';
            }
            $rackItems[] = $row;
        }

        return $rackItems;
    }

    /**
     * @param list<array<string, mixed>> $rackItems
     *
     * @return list<array<string, mixed>>
     */
    private function buildRackItemsForSvgPayload(array $rackItems, int $rackUnits): array
    {
        $rackItemsForSvg = [];
        foreach ($rackItems as $ri) {
            $up = (int) ($ri['u_position'] ?? 0);
            if ($up < 1 || $up > $rackUnits) {
                continue;
            }
            $h0 = max(1, (int) ($ri['u_height'] ?? 1));
            if ($up - $h0 + 1 < 1) {
                $h0 = $up;
            }
            $rackItemsForSvg[] = [
                'id'              => (int) ($ri['id'] ?? 0),
                'u_position'      => $up,
                'u_height'        => $h0,
                'label'           => (string) ($ri['label'] ?? ''),
                'device_type'     => (string) ($ri['device_type'] ?? 'otro'),
                'delete_url'      => (string) ($ri['delete_url'] ?? ''),
                'resize_url'      => (string) ($ri['resize_url'] ?? ''),
                'equipo_icon_svg' => (string) ($ri['equipo_icon_svg'] ?? ''),
            ];
        }

        return $rackItemsForSvg;
    }

    private function renderRackGeneratedSvg(int $projectId, bool $editable = true): ?string
    {
        helper('rack_svg');
        $project = model(ProjectModel::class)->find($projectId);
        if ($project === null) {
            return null;
        }
        $spec = $this->rackSpecFromProject($project);
        if ($spec === null) {
            return null;
        }
        $rackItems        = $this->collectEnrichedRackItems($projectId, $spec['units'], $editable);
        $rackItemsForSvg = $this->buildRackItemsForSvgPayload($rackItems, $spec['units']);

        return rack_generate_front_svg($spec['units'], [
            'title'     => $spec['title'],
            'items'     => $rackItemsForSvg,
            'read_only' => ! $editable,
        ]);
    }

    private function wantsRackJsonResponse(): bool
    {
        if ($this->request->isAJAX()) {
            return true;
        }
        $accept = strtolower($this->request->getHeaderLine('Accept'));

        return str_contains($accept, 'application/json');
    }

    private function rackJsonError(int $status, string $message): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'ok'    => false,
            'error' => $message,
        ]);
    }

    public function index(int $projectId): string|ResponseInterface
    {
        if (! $this->isAdmin() && ! $this->isInstalador()) {
            return redirect()->to(site_url('projects/' . $projectId))->with('error', 'No tienes acceso al rack de este proyecto.');
        }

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

        $rackType = null;
        $rackTypeId = (int) ($project['rack_type_id'] ?? 0);
        if ($rackTypeId > 0) {
            $rackType = model(RackTypeModel::class)->find($rackTypeId);
        }

        helper('rack_svg');

        $equiposInstalacionAll = model(EquipoModel::class)
            ->where('active', 1)
            ->where('is_instalacion', 1)
            ->where('is_cctv', 0)
            ->orderBy('name', 'ASC')
            ->findAll();
        $equiposInstalacion = [];
        foreach ($equiposInstalacionAll as $eqRow) {
            $raw = trim((string) ($eqRow['icon_svg'] ?? ''));
            if (rack_equipo_icon_image_href($raw) !== null) {
                $equiposInstalacion[] = $eqRow;
            }
        }

        $rackUnits = $rackType !== null ? (int) ($rackType['unit_count'] ?? 0) : 0;
        $rackReadOnly      = ! $this->canManageRack();
        $rackItems         = $rackUnits > 0 ? $this->collectEnrichedRackItems($projectId, $rackUnits, ! $rackReadOnly) : [];
        $rackItemsForSvg   = $rackUnits > 0 ? $this->buildRackItemsForSvgPayload($rackItems, $rackUnits) : [];

        return $this->viewWithLayout('rack/index', [
            'title'               => 'Rack — ' . $project['name'],
            'project'             => $project,
            'planBarBrand'        => $planBarBrand,
            'planBarCity'         => $planBarCity,
            'rackType'            => $rackType,
            'equiposInstalacion'  => $equiposInstalacion,
            'rackItemsForSvg'     => $rackItemsForSvg,
            'rackReadOnly'        => $rackReadOnly,
        ]);
    }

    public function store(int $projectId): ResponseInterface
    {
        $wantsJson = $this->wantsRackJsonResponse();

        if (! $this->canManageRack()) {
            if ($wantsJson) {
                return $this->rackJsonError(403, 'Sin permisos.');
            }

            return redirect()->back()->with('error', 'Sin permisos.');
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        helper('rack_svg');

        $project = $projects->find($projectId);
        if ($project === null) {
            if ($wantsJson) {
                return $this->rackJsonError(404, 'Proyecto no encontrado.');
            }

            return redirect()->to(site_url('projects'))->with('error', 'Proyecto no encontrado.');
        }

        $rackUnits = 0;
        $rackTypeId = (int) ($project['rack_type_id'] ?? 0);
        if ($rackTypeId > 0) {
            $rackTypeRow = model(RackTypeModel::class)->find($rackTypeId);
            if ($rackTypeRow !== null) {
                $rackUnits = (int) ($rackTypeRow['unit_count'] ?? 0);
            }
        }

        $uRaw = $this->request->getPost('u_position');
        $uPos = ($uRaw !== '' && $uRaw !== null) ? (int) $uRaw : 0;
        if ($rackUnits < 1 || $uPos < 1 || $uPos > $rackUnits) {
            $msg = $rackUnits < 1
                ? 'El proyecto no tiene un tipo de rack con altura en U; no se puede colocar el equipo.'
                : 'Suelta el equipo sobre un hueco U del rack (entre 1 y ' . $rackUnits . ').';
            if ($wantsJson) {
                return $this->rackJsonError(422, $msg);
            }

            return redirect()->back()->with('error', $msg);
        }

        $type = (string) $this->request->getPost('device_type');

        if (! in_array($type, RackItemModel::DEVICE_TYPES, true)) {
            $type = 'otro';
        }

        $label = trim((string) $this->request->getPost('label'));
        $equipoId = (int) $this->request->getPost('equipo_id');
        $equipoId = $equipoId > 0 ? $equipoId : 0;

        if ($equipoId > 0) {
            $eq = model(EquipoModel::class)->find($equipoId);
            if (
                $eq === null
                || (int) ($eq['active'] ?? 0) !== 1
                || (int) ($eq['is_instalacion'] ?? 0) !== 1
                || (int) ($eq['is_cctv'] ?? 0) !== 0
            ) {
                $equipoId = 0;
            } elseif (rack_equipo_icon_image_href(trim((string) ($eq['icon_svg'] ?? ''))) === null) {
                $msg = 'El equipo de red debe tener un gráfico SVG (archivo, URL .svg o SVG embebido) para colocarse en el rack.';
                if ($wantsJson) {
                    return $this->rackJsonError(422, $msg);
                }

                return redirect()->back()->with('error', $msg);
            } elseif ($label === '') {
                $label = trim((string) ($eq['name'] ?? ''));
            }
        }

        if ($label === '') {
            $label = 'Equipo';
        }

        $insert = [
            'project_id'   => $projectId,
            'device_type'  => $type,
            'u_position'   => $uPos,
            'u_height'     => 1,
            'label'        => $label,
            'notes'        => (string) $this->request->getPost('notes'),
        ];

        if ($equipoId > 0) {
            $insert['equipo_id'] = $equipoId;
        }

        $rackModel = model(RackItemModel::class);
        $mine      = $this->rackItemURange($insert, $rackUnits);
        if ($mine !== null) {
            foreach ($rackModel->where('project_id', $projectId)->findAll() as $o) {
                $or = $this->rackItemURange($o, $rackUnits);
                if ($or === null) {
                    continue;
                }
                if ($this->rackRangesOverlap($mine[0], $mine[1], $or[0], $or[1])) {
                    $msg = 'Esa posición U ya está ocupada por otro equipo.';
                    if ($wantsJson) {
                        return $this->rackJsonError(422, $msg);
                    }

                    return redirect()->back()->with('error', $msg);
                }
            }
        }

        if ($rackModel->insert($insert) === false) {
            if ($wantsJson) {
                return $this->rackJsonError(500, 'No se pudo guardar el equipo en el rack.');
            }

            return redirect()->back()->with('error', 'No se pudo guardar el equipo en el rack.');
        }

        if ($wantsJson) {
            $svg = $this->renderRackGeneratedSvg($projectId);

            return $this->response->setJSON([
                'ok'      => true,
                'svgHtml' => $svg ?? '',
            ]);
        }

        return redirect()->back();
    }

    public function delete(int $projectId, int $itemId): ResponseInterface
    {
        $wantsJson = $this->wantsRackJsonResponse();

        if (! $this->canManageRack()) {
            if ($wantsJson) {
                return $this->rackJsonError(403, 'Sin permisos.');
            }

            return redirect()->back()->with('error', 'Sin permisos.');
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        helper('rack_svg');

        $rack = model(RackItemModel::class);
        $row  = $rack->find($itemId);

        if ($row === null || (int) $row['project_id'] !== $projectId) {
            if ($wantsJson) {
                return $this->rackJsonError(404, 'Ítem no encontrado.');
            }

            return redirect()->back()->with('error', 'Ítem no encontrado.');
        }

        $rack->delete($itemId);

        if ($wantsJson) {
            $svg = $this->renderRackGeneratedSvg($projectId);

            return $this->response->setJSON([
                'ok'      => true,
                'svgHtml' => $svg ?? '',
            ]);
        }

        return redirect()->back();
    }

    public function moveItemPosition(int $projectId, int $itemId): ResponseInterface
    {
        $wantsJson = $this->wantsRackJsonResponse();

        if (! $this->canManageRack()) {
            if ($wantsJson) {
                return $this->rackJsonError(403, 'Sin permisos.');
            }

            return redirect()->back()->with('error', 'Sin permisos.');
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        helper('rack_svg');

        $project = $projects->find($projectId);
        if ($project === null) {
            if ($wantsJson) {
                return $this->rackJsonError(404, 'Proyecto no encontrado.');
            }

            return redirect()->to(site_url('projects'))->with('error', 'Proyecto no encontrado.');
        }

        $spec = $this->rackSpecFromProject($project);
        if ($spec === null) {
            $msg = 'El proyecto no tiene un tipo de rack con altura en U.';
            if ($wantsJson) {
                return $this->rackJsonError(422, $msg);
            }

            return redirect()->back()->with('error', $msg);
        }

        $rackUnits = $spec['units'];
        $uRaw      = $this->request->getPost('u_position');
        $uPos      = ($uRaw !== '' && $uRaw !== null) ? (int) $uRaw : 0;
        if ($uPos < 1 || $uPos > $rackUnits) {
            $msg = 'Indica una posición U válida (entre 1 y ' . $rackUnits . ').';
            if ($wantsJson) {
                return $this->rackJsonError(422, $msg);
            }

            return redirect()->back()->with('error', $msg);
        }

        $rack = model(RackItemModel::class);
        $row  = $rack->find($itemId);

        if ($row === null || (int) $row['project_id'] !== $projectId) {
            if ($wantsJson) {
                return $this->rackJsonError(404, 'Ítem no encontrado.');
            }

            return redirect()->back()->with('error', 'Ítem no encontrado.');
        }

        $h = max(1, (int) ($row['u_height'] ?? 1));
        $newLow  = $uPos - $h + 1;
        $newHigh = $uPos;

        if ($newLow < 1) {
            $msg = 'Esa posición no cabe: el equipo ocupa demasiadas U hacia abajo.';
            if ($wantsJson) {
                return $this->rackJsonError(422, $msg);
            }

            return redirect()->back()->with('error', $msg);
        }

        if ((int) ($row['u_position'] ?? 0) === $uPos) {
            if ($wantsJson) {
                $svg = $this->renderRackGeneratedSvg($projectId);

                return $this->response->setJSON([
                    'ok'      => true,
                    'svgHtml' => $svg ?? '',
                ]);
            }

            return redirect()->back();
        }

        $others = $rack->where('project_id', $projectId)->where('id !=', $itemId)->findAll();
        foreach ($others as $o) {
            $or = $this->rackItemURange($o, $rackUnits);
            if ($or === null) {
                continue;
            }
            if ($this->rackRangesOverlap($newLow, $newHigh, $or[0], $or[1])) {
                $msg = 'Esa posición choca con otro equipo del rack.';
                if ($wantsJson) {
                    return $this->rackJsonError(422, $msg);
                }

                return redirect()->back()->with('error', $msg);
            }
        }

        if ($rack->update($itemId, ['u_position' => $uPos]) === false) {
            if ($wantsJson) {
                return $this->rackJsonError(500, 'No se pudo mover el equipo.');
            }

            return redirect()->back()->with('error', 'No se pudo mover el equipo.');
        }

        if ($wantsJson) {
            $svg = $this->renderRackGeneratedSvg($projectId);

            return $this->response->setJSON([
                'ok'      => true,
                'svgHtml' => $svg ?? '',
            ]);
        }

        return redirect()->back();
    }

    public function setItemHeight(int $projectId, int $itemId): ResponseInterface
    {
        $wantsJson = $this->wantsRackJsonResponse();

        if (! $this->canManageRack()) {
            if ($wantsJson) {
                return $this->rackJsonError(403, 'Sin permisos.');
            }

            return redirect()->back()->with('error', 'Sin permisos.');
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        helper('rack_svg');

        $project = $projects->find($projectId);
        if ($project === null) {
            if ($wantsJson) {
                return $this->rackJsonError(404, 'Proyecto no encontrado.');
            }

            return redirect()->to(site_url('projects'))->with('error', 'Proyecto no encontrado.');
        }

        $spec = $this->rackSpecFromProject($project);
        if ($spec === null) {
            $msg = 'El proyecto no tiene un tipo de rack con altura en U.';
            if ($wantsJson) {
                return $this->rackJsonError(422, $msg);
            }

            return redirect()->back()->with('error', $msg);
        }

        $rackUnits = $spec['units'];
        $hRaw      = $this->request->getPost('u_height');
        $newH      = ($hRaw !== '' && $hRaw !== null) ? (int) $hRaw : 0;
        if ($newH < 1) {
            $msg = 'Indica una altura en U válida (mínimo 1).';
            if ($wantsJson) {
                return $this->rackJsonError(422, $msg);
            }

            return redirect()->back()->with('error', $msg);
        }

        $rack = model(RackItemModel::class);
        $row  = $rack->find($itemId);

        if ($row === null || (int) $row['project_id'] !== $projectId) {
            if ($wantsJson) {
                return $this->rackJsonError(404, 'Ítem no encontrado.');
            }

            return redirect()->back()->with('error', 'Ítem no encontrado.');
        }

        $top = (int) ($row['u_position'] ?? 0);
        if ($top < 1 || $top > $rackUnits) {
            if ($wantsJson) {
                return $this->rackJsonError(422, 'Posición U del ítem no válida.');
            }

            return redirect()->back()->with('error', 'Posición U del ítem no válida.');
        }

        if ($newH > $top) {
            $msg = 'La altura en U no puede ser mayor que la posición superior del equipo (U ' . $top . ').';
            if ($wantsJson) {
                return $this->rackJsonError(422, $msg);
            }

            return redirect()->back()->with('error', $msg);
        }

        $newLow  = $top - $newH + 1;
        $newHigh = $top;

        if ($newLow < 1) {
            $msg = 'La altura sobrepasa el fondo del rack.';
            if ($wantsJson) {
                return $this->rackJsonError(422, $msg);
            }

            return redirect()->back()->with('error', $msg);
        }

        $curH = max(1, (int) ($row['u_height'] ?? 1));
        if ($curH === $newH) {
            if ($wantsJson) {
                $svg = $this->renderRackGeneratedSvg($projectId);

                return $this->response->setJSON([
                    'ok'      => true,
                    'svgHtml' => $svg ?? '',
                ]);
            }

            return redirect()->back();
        }

        $others = $rack->where('project_id', $projectId)->where('id !=', $itemId)->findAll();
        foreach ($others as $o) {
            $or = $this->rackItemURange($o, $rackUnits);
            if ($or === null) {
                continue;
            }
            if ($this->rackRangesOverlap($newLow, $newHigh, $or[0], $or[1])) {
                $msg = 'Esa altura choca con otro equipo del rack.';
                if ($wantsJson) {
                    return $this->rackJsonError(422, $msg);
                }

                return redirect()->back()->with('error', $msg);
            }
        }

        if ($rack->update($itemId, ['u_height' => $newH]) === false) {
            if ($wantsJson) {
                return $this->rackJsonError(500, 'No se pudo actualizar la altura del equipo.');
            }

            return redirect()->back()->with('error', 'No se pudo actualizar la altura del equipo.');
        }

        if ($wantsJson) {
            $svg = $this->renderRackGeneratedSvg($projectId);

            return $this->response->setJSON([
                'ok'      => true,
                'svgHtml' => $svg ?? '',
            ]);
        }

        return redirect()->back();
    }
}
