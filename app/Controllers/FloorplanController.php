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
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\ResponseInterface;
use JsonException;
use Throwable;

class FloorplanController extends BaseController
{
    public function show(int $projectId): string|ResponseInterface
    {
        return $this->renderFloorplanEditor($projectId, false, false);
    }

    /**
     * Vista «Sembrado de equipos» (ruta /barras): mismo editor que el plano (misma imagen y colocaciones).
     */
    public function barras(int $projectId): string|ResponseInterface
    {
        return $this->renderFloorplanEditor($projectId, false, true);
    }

    /** Vista «Inventario»: mismo lienzo que el plano; panel lateral para alias y número de serie (solo lectura en etiqueta). */
    public function inventory(int $projectId): string|ResponseInterface
    {
        if ($this->isInstalador()) {
            return redirect()->to(site_url('projects/' . $projectId))->with('error', 'El instalador no tiene acceso a Inventario.');
        }

        return $this->renderFloorplanEditor($projectId, true, false);
    }

    private function renderFloorplanEditor(int $projectId, bool $inventoryMode, bool $barrasMode = false): string|ResponseInterface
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

        $equiposCatalog            = [];
        $repetidoresCatalog        = [];
        $equiposCctvCatalog        = [];
        $equiposInstalacionCatalog = [];
        $materialDucteriaCatalog   = [];

        if (! $barrasMode) {
            $allEquipos = model(EquipoModel::class)
                ->where('active', 1)
                ->where('is_instalacion', 0)
                ->where('is_cctv', 0)
                ->orderBy('name', 'ASC')
                ->findAll();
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

            $equiposInstalacionCatalog = model(EquipoModel::class)
                ->where('active', 1)
                ->where('is_instalacion', 1)
                ->where('is_cctv', 0)
                ->orderBy('name', 'ASC')
                ->findAll();
        }

        $pageTitle = 'Plano — ' . $project['name'];
        if ($inventoryMode) {
            $pageTitle = 'Inventario — ' . $project['name'];
        } elseif ($barrasMode) {
            $pageTitle = 'Sembrado de equipos — ' . $project['name'];
        }

        return $this->viewWithLayout('floorplan/show', [
            'title'                     => $pageTitle,
            'project'                   => $project,
            'placements'                => $placements,
            'planBarBrand'              => $planBarBrand,
            'planBarCity'               => $planBarCity,
            'barrasCatalog'             => $barrasCatalog,
            'equiposCatalog'            => $equiposCatalog,
            'repetidoresCatalog'        => $repetidoresCatalog,
            'equiposCctvCatalog'        => $equiposCctvCatalog,
            'equiposInstalacionCatalog' => $equiposInstalacionCatalog,
            'materialDucteriaCatalog'   => $materialDucteriaCatalog,
            'inventoryMode'             => $inventoryMode,
            'barrasMode'                => $barrasMode,
            'isPlanAdmin'               => $this->isAdmin(),
            'authRoleKey'               => $this->authRoleKey(),
            'planEditorReadOnly'           => ! $this->isAdmin(),
            'planInstaladorRequestMode'    => $this->isInstalador() && ! $inventoryMode && ! $barrasMode,
            // Solo lectura en móvil para perfiles sin edición; el admin conserva catálogos y edición en cualquier ancho.
            'planSmartphoneViewerEnabled'  => ! $inventoryMode && ! $barrasMode && ! $this->isAdmin(),
        ]);
    }

    public function upload(int $projectId): ResponseInterface
    {
        if (! $this->isAdmin()) {
            return redirect()->back()->with('error', 'Sin permisos.');
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        $file = $this->request->getFile('floorplan');

        if ($file === null) {
            return redirect()->back()->with(
                'error',
                'No se recibió ningún archivo. Si el archivo es grande, en el hosting aumenta '
                . 'upload_max_filesize y post_max_size (cPanel → MultiPHP INI Editor o equivalente).',
            );
        }

        if (! $file->isValid()) {
            return redirect()->back()->with('error', $this->mensajeErrorSubidaPhp($file->getError()));
        }

        $mime = strtolower((string) $file->getMimeType());
        $mimesPermitidos = ['image/png', 'image/jpeg', 'image/webp', 'image/pjpeg'];
        if (! in_array($mime, $mimesPermitidos, true)) {
            return redirect()->back()->with(
                'error',
                'Solo PNG, JPG o WEBP. El servidor reportó tipo: ' . esc($mime) . '.',
            );
        }

        $dir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'floorplans';
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return redirect()->back()->with(
                'error',
                'No se pudo crear writable/uploads/floorplans. Revisa permisos de la carpeta writable/ (755 o 775).',
            );
        }

        if (! is_writable($dir)) {
            return redirect()->back()->with(
                'error',
                'No hay permiso de escritura en writable/uploads/floorplans. En el hosting asigna propietario al usuario del servidor web (p. ej. nobody, www-data, o el usuario de la cuenta).',
            );
        }

        $ext = strtolower((string) $file->guessExtension());
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        if (! in_array($ext, ['png', 'jpg', 'webp'], true)) {
            $ext = strtolower((string) $file->getClientExtension());
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
        }
        if (! in_array($ext, ['png', 'jpg', 'webp'], true)) {
            return redirect()->back()->with('error', 'No se pudo determinar una extensión válida (png, jpg, webp).');
        }

        $newName = 'project_' . $projectId . '.' . $ext;

        try {
            $file->move($dir, $newName, true);
        } catch (HTTPException $e) {
            log_message('error', 'Plano upload move: ' . $e->getMessage());

            return redirect()->back()->with(
                'error',
                'No se pudo guardar el archivo. Revisa permisos, espacio en disco y que move_uploaded_file esté permitido.',
            );
        }

        $relative = 'floorplans/' . $newName;

        $projects->update($projectId, [
            'floorplan_file' => $relative,
        ]);

        return redirect()->back()->with('message', 'Plano actualizado.');
    }

    public function saveScale(int $projectId): ResponseInterface
    {
        if (! $this->isAdmin()) {
            return redirect()->back()->with('error', 'Sin permisos.');
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        $scale = $this->request->getPost('scale_meters_per_pixel');

        if ($scale === null || $scale === '') {
            $projects->update($projectId, ['scale_meters_per_pixel' => null]);
        } else {
            $projects->update($projectId, [
                'scale_meters_per_pixel' => (float) str_replace(',', '.', (string) $scale),
            ]);
        }

        return redirect()->back()->with('message', 'Escala guardada.');
    }

    public function saveDimensions(int $projectId): ResponseInterface
    {
        if (! $this->isAdmin()) {
            return redirect()->back()->with('error', 'Sin permisos.');
        }

        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $deny;
        }

        $hRaw = $this->request->getPost('floorplan_height_m');
        $wRaw = $this->request->getPost('floorplan_width_m');

        $h = ($hRaw === null || $hRaw === '') ? null : (float) str_replace(',', '.', (string) $hRaw);
        $w = ($wRaw === null || $wRaw === '') ? null : (float) str_replace(',', '.', (string) $wRaw);

        if ($h !== null && $h < 0) {
            return redirect()->back()->with('error', 'Altura no válida.');
        }

        if ($w !== null && $w < 0) {
            return redirect()->back()->with('error', 'Ancho no válido.');
        }

        $projects->update($projectId, [
            'floorplan_height_m' => $h,
            'floorplan_width_m'  => $w,
        ]);

        return redirect()->back()->with('message', 'Guardado.');
    }

    /**
     * Sirve el PNG/JPG del plano tras comprobar acceso al proyecto.
     */
    public function image(int $projectId): ResponseInterface
    {
        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $project = $projects->find($projectId);

        if ($project === null || empty($project['floorplan_file'])) {
            return $this->response->setStatusCode(404);
        }

        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $project['floorplan_file'];

        if (! is_file($path)) {
            return $this->response->setStatusCode(404);
        }

        $mime = mime_content_type($path) ?: 'application/octet-stream';

        return $this->response->setHeader('Content-Type', $mime)->setBody(file_get_contents($path) ?: '');
    }

    public function placementsJson(int $projectId): ResponseInterface
    {
        $projects = model(ProjectModel::class);
        $deny     = $this->authorizeProject($projects, $projectId);

        if ($deny !== null) {
            return $this->response->setJSON(['ok' => false, 'error' => 'forbidden'])->setStatusCode(403);
        }

        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');

        $model = model(PlanPlacementModel::class);

        if ($this->request->is('post')) {
            $rawBody = (string) ($this->request->getBody() ?? '');
            $payload = null;
            $ct      = strtolower($this->request->getHeaderLine('Content-Type'));

            if (str_contains($ct, 'application/json') && $rawBody !== '') {
                try {
                    $decoded = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_IGNORE);
                    $payload = is_array($decoded) ? $decoded : null;
                } catch (JsonException) {
                    return $this->response->setJSON(['ok' => false, 'error' => 'invalid_json'])->setStatusCode(400);
                }
            }

            if (! $this->isAdmin()) {
                $saveContext = strtolower(trim((string) ($payload['save_context'] ?? '')));
                if ($this->isInstalador()) {
                    if (! in_array($saveContext, ['ducteria', 'cableado'], true)) {
                        return $this->response->setJSON([
                            'ok'    => false,
                            'error' => 'forbidden',
                            'hint'  => 'En el plano solo puedes solicitar cambios de posición; usa Ductería o Cableado para guardar avances.',
                        ])->setStatusCode(403);
                    }
                } else {
                    return $this->response->setJSON([
                        'ok'    => false,
                        'error' => 'forbidden',
                        'hint'  => 'Solo un administrador puede guardar colocaciones en el plano.',
                    ])->setStatusCode(403);
                }
            }

            // Form POST: el token CSRF llega en $_POST; en algunos entornos es más fiable que JSON en php://input tras filtros.
            if (! is_array($payload) || ! isset($payload['placements'])) {
                $formPl = $this->request->getPost('placements');
                if (is_string($formPl) && $formPl !== '') {
                    try {
                        $list = json_decode($formPl, true, 512, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_IGNORE);
                    } catch (JsonException) {
                        return $this->response->setJSON(['ok' => false, 'error' => 'invalid_placements_json'])->setStatusCode(400);
                    }

                    $payload = [
                        'placements'       => is_array($list) ? $list : [],
                        'placement_count'  => $this->request->getPost('placement_count'),
                    ];
                }
            }

            if (! is_array($payload) || ! isset($payload['placements']) || ! is_array($payload['placements'])) {
                return $this->response->setJSON(['ok' => false, 'error' => 'invalid_payload'])->setStatusCode(400);
            }

            if (! array_key_exists('placement_count', $payload)) {
                return $this->response->setJSON([
                    'ok'    => false,
                    'error' => 'placement_count_required',
                    'hint'  => 'Actualiza la página (Ctrl+F5) para cargar plan.js nuevo.',
                ])->setStatusCode(422);
            }

            $placementRows = $this->normalizePlacementsRowsToList($payload['placements']);
            $clientN       = (int) $payload['placement_count'];

            if ($clientN !== count($placementRows)) {
                $hint = ($clientN > 0 && $placementRows === [])
                    ? 'El cliente declaró piezas pero placements quedó sin filas válidas (revisa JSON o recarga forzada Ctrl+F5).'
                    : 'placement_count debe coincidir con el número de filas en placements.';

                return $this->response->setJSON([
                    'ok'               => false,
                    'error'            => 'placement_count_mismatch',
                    'placement_count'  => $clientN,
                    'parsed_row_count' => count($placementRows),
                    'hint'             => $hint,
                ])->setStatusCode(409);
            }

            $formPlProbe = is_string($this->request->getPost('placements')) ? (string) $this->request->getPost('placements') : '';
            $bodyProbe   = $rawBody !== '' ? $rawBody : $formPlProbe;
            if ($placementRows === [] && strlen($bodyProbe) > 220) {
                return $this->response->setJSON([
                    'ok'    => false,
                    'error' => 'placements_not_list',
                    'hint'  => 'placements debe ser un array de filas [{...}], no un solo objeto.',
                ])->setStatusCode(400);
            }

            $db = $model->db;

            try {
                $db->transStart();
                $model->where('project_id', $projectId)->delete();

                foreach ($placementRows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $itemType = strtolower(trim((string) ($row['item_type'] ?? 'equipo')));
                    if (! in_array($itemType, ['zona', 'barra', 'barra_forma', 'equipo', 'equipo_instalacion', 'material_ducteria', 'material_ducteria_forma'], true)) {
                        $itemType = 'equipo';
                    }

                    $metaForRow = $this->normalizePlacementMeta($row['meta'] ?? null);
                    $metaForRow = $this->stampCableadoAttributionInMeta($itemType, $metaForRow);

                    $ok = $model->insert([
                        'project_id' => $projectId,
                        'item_type'  => $itemType,
                        'label'      => (string) ($row['label'] ?? ''),
                        'pos_x'      => (float) ($row['pos_x'] ?? 0),
                        'pos_y'      => (float) ($row['pos_y'] ?? 0),
                        'rotation'   => (float) ($row['rotation'] ?? 0),
                        'meta'       => $metaForRow,
                    ], false);

                    if ($ok === false) {
                        $db->transRollback();

                        return $this->response->setJSON([
                            'ok'       => false,
                            'error'    => 'db_insert',
                            'messages' => $model->errors(),
                        ])->setStatusCode(500);
                    }
                }

                $db->transComplete();

                if ($db->transStatus() === false) {
                    return $this->response->setJSON(['ok' => false, 'error' => 'db_transaction'])->setStatusCode(500);
                }
            } catch (Throwable $e) {
                $db->transRollback();
                log_message('error', 'placements save: ' . $e->getMessage());

                return $this->response->setJSON(['ok' => false, 'error' => 'db_exception'])->setStatusCode(500);
            }

            $savedRows = $model->where('project_id', $projectId)->orderBy('id', 'ASC')->findAll();
            $progressPercent = ObraCableadoProgress::persistFromPlacementRows($projectId, $savedRows);

            return $this->response->setJSON([
                'ok'                => true,
                'mode'              => 'save',
                'saved_count'       => count($savedRows),
                'placements'        => $savedRows,
                'progress_percent'  => $progressPercent,
            ]);
        }

        $rows = $model->where('project_id', $projectId)->orderBy('id', 'ASC')->findAll();

        return $this->response->setJSON([
            'ok'         => true,
            'mode'       => 'list',
            'placements' => $rows,
        ]);
    }

    /**
     * El cliente debe enviar `placements: [{ fila }, ...]`.
     * Si por error se envía un solo objeto como mapa (`{ "item_type": "...", "pos_x": ... }`),
     * PHP hace foreach sobre sus claves y no inserta ninguna fila (DELETE ya corrió → plano vacío).
     *
     * @param  array<mixed> $placements
     * @return list<array<string, mixed>>
     */
    private function normalizePlacementsRowsToList(array $placements): array
    {
        if ($placements === []) {
            return [];
        }

        if (array_is_list($placements)) {
            /** @var list<array<string, mixed>> $out */
            $out = [];

            foreach ($placements as $row) {
                if (is_array($row)) {
                    $out[] = $row;
                }
            }

            return $out;
        }

        if (isset($placements['item_type']) || isset($placements['meta']) || isset($placements['pos_x']) || isset($placements['pos_y'])) {
            return [$placements];
        }

        return array_values(array_filter($placements, static fn ($row): bool => is_array($row)));
    }

    /**
     * Persistencia de quién marcó cableado_done: siempre desde la sesión (no confiar en el cliente).
     *
     * @param array<string, mixed> $meta
     *
     * @return array<string, mixed>
     */
    private function stampCableadoAttributionInMeta(string $itemType, array $meta): array
    {
        if (! in_array($itemType, ['equipo', 'equipo_instalacion'], true)) {
            return $meta;
        }

        if ($itemType === 'equipo_instalacion' && (int) ($meta['equipo_is_cctv'] ?? 0) !== 1) {
            unset($meta['cableado_done'], $meta['cableado_done_by_id'], $meta['cableado_done_by_name'], $meta['cableado_done_by_username'], $meta['cableado_done_at']);

            return $meta;
        }

        $done = (int) ($meta['cableado_done'] ?? 0) === 1;

        if (! $done) {
            unset($meta['cableado_done_by_id'], $meta['cableado_done_by_name'], $meta['cableado_done_by_username'], $meta['cableado_done_at']);

            return $meta;
        }

        $uid = $this->authUserId();

        if ($uid === null || $uid < 1) {
            unset($meta['cableado_done_by_id'], $meta['cableado_done_by_name'], $meta['cableado_done_by_username'], $meta['cableado_done_at']);

            return $meta;
        }

        $name     = trim((string) ($this->auth['name'] ?? ''));
        $username = trim((string) ($this->auth['username'] ?? ''));

        $meta['cableado_done_by_id'] = $uid;
        $meta['cableado_done_by_name'] = $name !== '' ? $name : $username;

        if ($username !== '') {
            $meta['cableado_done_by_username'] = $username;
        } else {
            unset($meta['cableado_done_by_username']);
        }

        $meta['cableado_done_at'] = date('c');

        return $meta;
    }

    private function normalizePlacementMeta(mixed $meta): array
    {
        if ($meta === null || $meta === '') {
            return [];
        }

        if (is_array($meta)) {
            return $meta;
        }

        if (is_object($meta)) {
            try {
                $json = json_encode($meta, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                $arr  = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

                return is_array($arr) ? $arr : [];
            } catch (JsonException) {
                return [];
            }
        }

        if (is_string($meta)) {
            try {
                $arr = json_decode($meta, true, 512, JSON_THROW_ON_ERROR);

                return is_array($arr) ? $arr : [];
            } catch (JsonException) {
                return [];
            }
        }

        return [];
    }

    /** Mensaje en español para códigos UPLOAD_ERR_* de PHP. */
    private function mensajeErrorSubidaPhp(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE => 'El archivo supera upload_max_filesize de PHP. En cPanel usa «MultiPHP INI Editor» y sube upload_max_filesize y post_max_filesize (post_max debe ser ≥ que el tamaño del archivo).',
            UPLOAD_ERR_FORM_SIZE => 'El archivo supera el límite MAX_FILE_SIZE del formulario.',
            UPLOAD_ERR_PARTIAL => 'La subida quedó incompleta (archivo parcial). Vuelve a intentar.',
            UPLOAD_ERR_NO_FILE => 'No se seleccionó ningún archivo.',
            UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene carpeta temporal para subidas (upload_tmp_dir). Contacta al hosting.',
            UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo temporal en disco (permisos o disco lleno).',
            UPLOAD_ERR_EXTENSION => 'Una extensión de PHP bloqueó la subida.',
            default => 'Archivo no válido (código de error ' . $error . ').',
        };
    }
}
