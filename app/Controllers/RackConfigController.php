<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\RackSitePrefsModel;
use App\Models\RackTypeModel;
use CodeIgniter\HTTP\ResponseInterface;

class RackConfigController extends BaseController
{
    private const BASE = 'admin/configuracion/rack';

    private const TYPE_HINT = 'Los tipos inactivos no se ofrecen en listados que solo muestran equipamiento activo.';

    /** Relative to FCPATH (public/). */
    private const ICON_UPLOAD_DIR = 'uploads/rack-type-icons';

    private const ICON_MAX_BYTES = 512 * 1024;

    public function index(): string
    {
        $types = model(RackTypeModel::class)->orderBy('name', 'ASC')->findAll();

        return $this->viewWithLayout('config/rack_index', [
            'title'     => 'Tipos de rack',
            'rackTypes' => $types,
            'basePath'  => self::BASE,
        ]);
    }

    public function create(): string
    {
        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_rack_type_form', $this->rackTypeFormViewData(
                site_url(self::BASE . '/nuevo'),
                '',
                '',
                42,
                '1',
                [],
                '',
                ''
            ));
        }

        return $this->viewWithLayout('catalog/rack_types_form', [
            'title' => 'Nuevo tipo de rack',
            'type'  => null,
        ]);
    }

    public function store(): ResponseInterface
    {
        $rules = [
            'name'       => 'required|min_length[2]|max_length[191]',
            'unit_count' => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[52]',
        ];

        if (! $this->validate($rules)) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_rack_type_form', $this->rackTypeFormViewData(
                    site_url(self::BASE . '/nuevo'),
                    (string) $this->request->getPost('name'),
                    '',
                    $this->postUnitCountOrDefault(),
                    (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    $this->validator->getErrors(),
                    '',
                    ''
                ));

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $upload = $this->consumeRackTypeSvgUpload(null);
        if ($upload['error'] !== null) {
            $errs = ['icon_svg_upload' => $upload['error']];
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_rack_type_form', $this->rackTypeFormViewData(
                    site_url(self::BASE . '/nuevo'),
                    (string) $this->request->getPost('name'),
                    '',
                    $this->postUnitCountOrDefault(),
                    (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    $errs,
                    '',
                    ''
                ));

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $errs);
        }

        model(RackTypeModel::class)->insert([
            'name'             => $this->request->getPost('name'),
            'icon_bootstrap'   => null,
            'icon_svg'         => $upload['relative'],
            'unit_count'       => $this->postUnitCountOrDefault(),
            'active'           => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Tipo de rack registrado.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Tipo de rack registrado.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $row = model(RackTypeModel::class)->find($id);

        if ($row === null) {
            return redirect()->to(site_url(self::BASE))->with('error', 'Registro no encontrado.');
        }

        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_rack_type_form', $this->rackTypeFormViewData(
                site_url(self::BASE . '/' . $id . '/editar'),
                (string) $row['name'],
                (string) ($row['icon_svg'] ?? ''),
                (int) ($row['unit_count'] ?? 42),
                ((int) ($row['active'] ?? 1)) === 1 ? '1' : '0',
                [],
                site_url(self::BASE . '/' . $id . '/eliminar'),
                (string) $row['name']
            ));
        }

        return redirect()->to(site_url(self::BASE));
    }

    public function update(int $id): ResponseInterface
    {
        $types = model(RackTypeModel::class);

        $rowBefore = $types->find($id);

        if ($rowBefore === null) {
            return redirect()->to(site_url(self::BASE))->with('error', 'Registro no encontrado.');
        }

        $rules = [
            'name'       => 'required|min_length[2]|max_length[191]',
            'unit_count' => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[52]',
        ];

        if (! $this->validate($rules)) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_rack_type_form', $this->rackTypeFormViewData(
                    site_url(self::BASE . '/' . $id . '/editar'),
                    (string) $this->request->getPost('name'),
                    (string) ($rowBefore['icon_svg'] ?? ''),
                    $this->postUnitCountOrDefault(),
                    (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    $this->validator->getErrors(),
                    site_url(self::BASE . '/' . $id . '/eliminar'),
                    (string) $this->request->getPost('name')
                ));

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $prevIcon = (string) ($rowBefore['icon_svg'] ?? '');
        $upload    = $this->consumeRackTypeSvgUpload($prevIcon);
        if ($upload['error'] !== null) {
            $errs = ['icon_svg_upload' => $upload['error']];
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_rack_type_form', $this->rackTypeFormViewData(
                    site_url(self::BASE . '/' . $id . '/editar'),
                    (string) $this->request->getPost('name'),
                    (string) ($rowBefore['icon_svg'] ?? ''),
                    $this->postUnitCountOrDefault(),
                    (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    $errs,
                    site_url(self::BASE . '/' . $id . '/eliminar'),
                    (string) $this->request->getPost('name')
                ));

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $errs);
        }

        $iconSvg = $upload['relative'] ?? $prevIcon;

        $types->update($id, [
            'name'             => $this->request->getPost('name'),
            'icon_bootstrap'   => null,
            'icon_svg'         => $iconSvg,
            'unit_count'       => $this->postUnitCountOrDefault(),
            'active'           => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Tipo de rack actualizado.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Tipo de rack actualizado.');
    }

    public function delete(int $id): ResponseInterface
    {
        $types   = model(RackTypeModel::class);
        $listUrl = site_url(self::BASE);

        $row = $types->find($id);

        if ($row === null) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(404, 'Registro no encontrado.');
            }

            return redirect()->to($listUrl)->with('error', 'Registro no encontrado.');
        }

        $prefsM = model(RackSitePrefsModel::class);
        $prefsM->ensureSingleton();
        $prefs = $prefsM->getSingleton();
        if ($prefs !== null && (int) ($prefs['selected_rack_type_id'] ?? 0) === $id) {
            $prefsM->updateSingleton(['selected_rack_type_id' => null]);
        }

        $this->deleteUploadedRackTypeIconIfManaged((string) ($row['icon_svg'] ?? ''));

        $types->delete($id);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogDeleteSuccess('Tipo de rack eliminado.');
        }

        return redirect()->to($listUrl)->with('message', 'Tipo de rack eliminado.');
    }

    private function postUnitCountOrDefault(): int
    {
        $n = (int) $this->request->getPost('unit_count');
        if ($n < 1) {
            return 1;
        }
        if ($n > 52) {
            return 52;
        }

        return $n;
    }

    /**
     * @param array<string, list<string>|string> $errors
     * @return array<string, mixed>
     */
    private function rackTypeFormViewData(
        string $formAction,
        string $name,
        string $iconSvg,
        int $unitCount,
        string $activeVal,
        array $errors,
        string $deleteUrl,
        string $deleteName
    ): array {
        return [
            'formAction'   => $formAction,
            'name'         => $name,
            'iconSvg'      => $iconSvg,
            'unitCount'    => $unitCount,
            'activeVal'    => $activeVal === '0' ? '0' : '1',
            'estatus_hint' => self::TYPE_HINT,
            'errors'       => $errors,
            'deleteUrl'    => $deleteUrl,
            'deleteName'   => $deleteName,
        ];
    }

    private function sanitizeInlineSvg(string $s): ?string
    {
        if (! str_contains($s, '<svg')) {
            return null;
        }
        $s = (string) preg_replace('/<script\\b[^>]*>[\\s\\S]*?<\\/script>/i', '', $s);
        $s = (string) preg_replace('/\\son\\w+\\s*=\\s*(?:"[^"]*"|\'[^\']*\'|[^\\s>]+)/i', '', $s);
        if (strlen($s) > 60000) {
            return null;
        }
        if (! str_contains($s, '<svg')) {
            return null;
        }

        return $s;
    }

    /**
     * @return array{relative: ?string, error: ?string}
     */
    private function consumeRackTypeSvgUpload(?string $previousStoredIconSvg): array
    {
        $file = $this->request->getFile('icon_svg_upload');
        if ($file === null || ! $file->isValid()) {
            $errCode = $file !== null ? (int) $file->getError() : UPLOAD_ERR_NO_FILE;
            if ($errCode === UPLOAD_ERR_NO_FILE) {
                return ['relative' => null, 'error' => null];
            }

            return ['relative' => null, 'error' => 'No se pudo subir el archivo. Intenta de nuevo.'];
        }

        if ($file->getSize() > self::ICON_MAX_BYTES) {
            return ['relative' => null, 'error' => 'El SVG no debe superar 512 KB.'];
        }

        $ext = strtolower((string) $file->getClientExtension());
        if ($ext !== 'svg') {
            return ['relative' => null, 'error' => 'Solo se admiten archivos .svg.'];
        }

        $tmp = $file->getTempName();
        $raw = is_readable($tmp) ? (string) file_get_contents($tmp) : '';
        if ($raw === '') {
            return ['relative' => null, 'error' => 'No se pudo leer el archivo subido.'];
        }

        $clean = $this->sanitizeInlineSvg($raw);
        if ($clean === null) {
            return ['relative' => null, 'error' => 'El archivo no es un SVG válido o contiene elementos no permitidos (p. ej. scripts).'];
        }

        $dir = FCPATH . self::ICON_UPLOAD_DIR;
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return ['relative' => null, 'error' => 'No se pudo crear la carpeta de iconos en el servidor.'];
        }

        $name     = 'rk_' . bin2hex(random_bytes(16)) . '.svg';
        $destFull = $dir . DIRECTORY_SEPARATOR . $name;
        $relative = self::ICON_UPLOAD_DIR . '/' . $name;

        if (file_put_contents($destFull, $clean) === false) {
            return ['relative' => null, 'error' => 'No se pudo guardar el SVG.'];
        }

        $prev = $previousStoredIconSvg !== null ? trim(str_replace('\\', '/', $previousStoredIconSvg)) : '';
        if ($prev !== '' && $prev !== $relative) {
            $this->deleteUploadedRackTypeIconIfManaged($prev);
        }

        return ['relative' => $relative, 'error' => null];
    }

    private function deleteUploadedRackTypeIconIfManaged(string $stored): void
    {
        $stored = trim(str_replace('\\', '/', $stored));
        if ($stored === '' || ! preg_match('#^uploads/rack-type-icons/([a-zA-Z0-9._-]+\.svg)$#i', $stored, $m)) {
            return;
        }

        $full = FCPATH . self::ICON_UPLOAD_DIR . DIRECTORY_SEPARATOR . $m[1];
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
