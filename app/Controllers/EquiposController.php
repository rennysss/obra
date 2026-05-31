<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\EquipoModel;
use CodeIgniter\HTTP\ResponseInterface;

class EquiposController extends BaseController
{
    /** Relative to FCPATH (public/), same style as avatars. */
    private const ICON_UPLOAD_DIR = 'uploads/equipo-icons';

    private const ICON_MAX_BYTES = 512 * 1024;

    protected function catalogBase(): string
    {
        return 'admin/configuracion/equipos';
    }

    protected function isWifiCatalog(): bool
    {
        return false;
    }

    protected function isInstalacionCatalog(): bool
    {
        return false;
    }

    protected function isCctvCatalog(): bool
    {
        return false;
    }

    /** Catálogo «Equipos POS» (no Wi‑Fi / instalación / CCTV). */
    protected function isPosCatalog(): bool
    {
        return ! $this->isWifiCatalog()
            && ! $this->isInstalacionCatalog()
            && ! $this->isCctvCatalog();
    }

    public function index(): string
    {
        $builder = model(EquipoModel::class)->orderBy('name', 'ASC');
        if ($this->isInstalacionCatalog()) {
            $builder = $builder->where('is_instalacion', 1)->where('is_cctv', 0);
        } elseif ($this->isWifiCatalog()) {
            $builder = $builder->where('is_repetidor', 1)->where('is_instalacion', 0)->where('is_cctv', 0);
        } elseif ($this->isCctvCatalog()) {
            $builder = $builder->where('is_cctv', 1)->where('is_instalacion', 0)->where('is_repetidor', 0);
        } else {
            // Equipos POS: sin instalación, CCTV ni repetidores Wi‑Fi (estos van solo en «Equipos WiFi»).
            $builder = $builder->where('is_instalacion', 0)->where('is_cctv', 0)->where('is_repetidor', 0);
        }

        $title         = 'Equipos POS';
        $newModalTitle = 'Nuevo equipo';
        $editTitle     = 'Editar equipo';
        if ($this->isInstalacionCatalog()) {
            $title         = 'Equipos de red';
            $newModalTitle = 'Nuevo equipo de red';
            $editTitle     = 'Editar equipo de red';
        } elseif ($this->isWifiCatalog()) {
            $title         = 'Equipos WiFi';
            $newModalTitle = 'Nuevo equipo WiFi';
            $editTitle     = 'Editar equipo WiFi';
        } elseif ($this->isCctvCatalog()) {
            $title         = 'Equipos CCTV';
            $newModalTitle = 'Nuevo equipo CCTV';
            $editTitle     = 'Editar equipo CCTV';
        }

        return $this->viewWithLayout('catalog/config_catalog_index', [
            'title'                  => $title,
            'rows'                   => $builder->findAll(),
            'basePath'               => $this->catalogBase(),
            'newModalTitle'          => $newModalTitle,
            'editModalTitle'         => $editTitle,
            'newButtonTitle'         => 'Nuevo',
            'showIconColumn'         => true,
            'showRepeaterNameBadge'  => false,
            'iconColumnSvgOnly'      => $this->isInstalacionCatalog(),
        ]);
    }

    public function create(): string
    {
        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_equipo_form', $this->equipoFormViewData(
                site_url($this->catalogBase() . '/nuevo'),
                '',
                '',
                '1',
                $this->isWifiCatalog() ? '1' : '0',
                [],
                '',
                ''
            ));
        }

        $formTitle = 'Nuevo equipo';
        if ($this->isInstalacionCatalog()) {
            $formTitle = 'Nuevo equipo de red';
        } elseif ($this->isWifiCatalog()) {
            $formTitle = 'Nuevo equipo WiFi';
        } elseif ($this->isCctvCatalog()) {
            $formTitle = 'Nuevo equipo CCTV';
        }

        return $this->viewWithLayout('catalog/equipos_form', [
            'title'             => $formTitle,
            'equipo'            => null,
            'catalogBase'       => $this->catalogBase(),
            'wifiCatalogOnly'   => $this->isWifiCatalog(),
            'cctvCatalogOnly'   => $this->isCctvCatalog(),
            'posCatalogOnly'    => $this->isPosCatalog(),
        ]);
    }

    public function store(): ResponseInterface
    {
        $rules = [
            'name' => 'required|min_length[2]|max_length[191]',
        ];

        if (! $this->validate($rules)) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_equipo_form', $this->equipoFormViewData(
                    site_url($this->catalogBase() . '/nuevo'),
                    (string) $this->request->getPost('name'),
                    '',
                    (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    $this->postIsRepetidorAsString(),
                    $this->validator->getErrors(),
                    '',
                    ''
                ));

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $upload = $this->consumeEquipoSvgUpload(null);
        if ($upload['error'] !== null) {
            $errs = ['icon_svg_upload' => $upload['error']];
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_equipo_form', $this->equipoFormViewData(
                    site_url($this->catalogBase() . '/nuevo'),
                    (string) $this->request->getPost('name'),
                    '',
                    (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    $this->postIsRepetidorAsString(),
                    $errs,
                    '',
                    ''
                ));

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $errs);
        }

        $iconSvg = $upload['relative'];

        model(EquipoModel::class)->insert([
            'name'             => $this->request->getPost('name'),
            'icon_bootstrap'   => null,
            'icon_svg'         => $iconSvg,
            'active'           => (int) $this->request->getPost('active') === 1 ? 1 : 0,
            'is_repetidor'     => $this->postIsRepetidorAsInt(),
            'is_instalacion'   => $this->postIsInstalacionAsInt(),
            'is_cctv'          => $this->postIsCctvAsInt(),
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Equipo registrado.');
        }

        return redirect()->to(site_url($this->catalogBase()))->with('message', 'Equipo registrado.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $row = model(EquipoModel::class)->find($id);

        if ($row === null) {
            return redirect()->to(site_url($this->catalogBase()))->with('error', 'Registro no encontrado.');
        }

        if ($this->isInstalacionCatalog()) {
            if (((int) ($row['is_instalacion'] ?? 0)) !== 1 || ((int) ($row['is_cctv'] ?? 0)) !== 0) {
                return redirect()->to(site_url($this->catalogBase()))->with(
                    'error',
                    'Este registro no pertenece a Equipos de red.'
                );
            }
        } elseif ($this->isWifiCatalog()) {
            if (((int) ($row['is_repetidor'] ?? 0)) !== 1
                || ((int) ($row['is_instalacion'] ?? 0)) !== 0
                || ((int) ($row['is_cctv'] ?? 0)) !== 0) {
                return redirect()->to(site_url($this->catalogBase()))->with(
                    'error',
                    'Este equipo no es repetidor Wi‑Fi. Edítalo en Configuración → Equipos POS.'
                );
            }
        } elseif ($this->isCctvCatalog()) {
            if (((int) ($row['is_cctv'] ?? 0)) !== 1
                || ((int) ($row['is_instalacion'] ?? 0)) !== 0
                || ((int) ($row['is_repetidor'] ?? 0)) !== 0) {
                return redirect()->to(site_url($this->catalogBase()))->with(
                    'error',
                    'Este registro no pertenece a Equipos CCTV.'
                );
            }
        } elseif (((int) ($row['is_instalacion'] ?? 0)) === 1) {
            return redirect()->to(site_url('admin/configuracion/equipos-instalacion'))->with(
                'error',
                'Este equipo pertenece a Equipos de red.'
            );
        } elseif (((int) ($row['is_cctv'] ?? 0)) === 1) {
            return redirect()->to(site_url('admin/configuracion/equipos-cctv'))->with(
                'error',
                'Este equipo pertenece a Equipos CCTV.'
            );
        } elseif (((int) ($row['is_repetidor'] ?? 0)) === 1) {
            return redirect()->to(site_url('admin/configuracion/equipos-wifi'))->with(
                'error',
                'Este equipo es repetidor Wi‑Fi. Edítalo en Configuración → Equipos WiFi.'
            );
        }

        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_equipo_form', $this->equipoFormViewData(
                site_url($this->catalogBase() . '/' . $id . '/editar'),
                (string) $row['name'],
                (string) ($row['icon_svg'] ?? ''),
                ((int) ($row['active'] ?? 1)) === 1 ? '1' : '0',
                ((int) ($row['is_repetidor'] ?? 0)) === 1 ? '1' : '0',
                [],
                site_url($this->catalogBase() . '/' . $id . '/eliminar'),
                (string) $row['name']
            ));
        }

        return redirect()->to(site_url($this->catalogBase()));
    }

    public function update(int $id): ResponseInterface
    {
        $equipos = model(EquipoModel::class);

        $rowBefore = $equipos->find($id);

        if ($rowBefore === null) {
            return redirect()->to(site_url($this->catalogBase()))->with('error', 'Registro no encontrado.');
        }

        if ($this->isInstalacionCatalog()) {
            if (((int) ($rowBefore['is_instalacion'] ?? 0)) !== 1 || ((int) ($rowBefore['is_cctv'] ?? 0)) !== 0) {
                return redirect()->to(site_url($this->catalogBase()))->with(
                    'error',
                    'Este registro no pertenece a Equipos de red.'
                );
            }
        } elseif ($this->isWifiCatalog()) {
            if (((int) ($rowBefore['is_repetidor'] ?? 0)) !== 1
                || ((int) ($rowBefore['is_instalacion'] ?? 0)) !== 0
                || ((int) ($rowBefore['is_cctv'] ?? 0)) !== 0) {
                return redirect()->to(site_url($this->catalogBase()))->with(
                    'error',
                    'Este equipo no es repetidor Wi‑Fi. Edítalo en Configuración → Equipos POS.'
                );
            }
        } elseif ($this->isCctvCatalog()) {
            if (((int) ($rowBefore['is_cctv'] ?? 0)) !== 1
                || ((int) ($rowBefore['is_instalacion'] ?? 0)) !== 0
                || ((int) ($rowBefore['is_repetidor'] ?? 0)) !== 0) {
                return redirect()->to(site_url($this->catalogBase()))->with(
                    'error',
                    'Este registro no pertenece a Equipos CCTV.'
                );
            }
        } elseif (((int) ($rowBefore['is_instalacion'] ?? 0)) === 1) {
            return redirect()->to(site_url('admin/configuracion/equipos-instalacion'))->with(
                'error',
                'Este equipo pertenece a Equipos de red.'
            );
        } elseif (((int) ($rowBefore['is_cctv'] ?? 0)) === 1) {
            return redirect()->to(site_url('admin/configuracion/equipos-cctv'))->with(
                'error',
                'Este equipo pertenece a Equipos CCTV.'
            );
        } elseif (((int) ($rowBefore['is_repetidor'] ?? 0)) === 1) {
            return redirect()->to(site_url('admin/configuracion/equipos-wifi'))->with(
                'error',
                'Este equipo es repetidor Wi‑Fi. Edítalo en Configuración → Equipos WiFi.'
            );
        }

        $rules = [
            'name' => 'required|min_length[2]|max_length[191]',
        ];

        if (! $this->validate($rules)) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_equipo_form', $this->equipoFormViewData(
                    site_url($this->catalogBase() . '/' . $id . '/editar'),
                    (string) $this->request->getPost('name'),
                    (string) ($rowBefore['icon_svg'] ?? ''),
                    (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    $this->postIsRepetidorAsString(),
                    $this->validator->getErrors(),
                    site_url($this->catalogBase() . '/' . $id . '/eliminar'),
                    (string) $this->request->getPost('name')
                ));

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $prevIcon = (string) ($rowBefore['icon_svg'] ?? '');
        $upload   = $this->consumeEquipoSvgUpload($prevIcon);
        if ($upload['error'] !== null) {
            $errs = ['icon_svg_upload' => $upload['error']];
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_equipo_form', $this->equipoFormViewData(
                    site_url($this->catalogBase() . '/' . $id . '/editar'),
                    (string) $this->request->getPost('name'),
                    (string) ($rowBefore['icon_svg'] ?? ''),
                    (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    $this->postIsRepetidorAsString(),
                    $errs,
                    site_url($this->catalogBase() . '/' . $id . '/eliminar'),
                    (string) $this->request->getPost('name')
                ));

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $errs);
        }

        $iconSvg = $upload['relative'] ?? $prevIcon;

        $equipos->update($id, [
            'name'             => $this->request->getPost('name'),
            'icon_bootstrap'   => null,
            'icon_svg'         => $iconSvg,
            'active'           => (int) $this->request->getPost('active') === 1 ? 1 : 0,
            'is_repetidor'     => $this->postIsRepetidorAsInt(),
            'is_instalacion'   => $this->postIsInstalacionAsInt(),
            'is_cctv'          => $this->postIsCctvAsInt(),
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Equipo actualizado.');
        }

        return redirect()->to(site_url($this->catalogBase()))->with('message', 'Equipo actualizado.');
    }

    public function delete(int $id): ResponseInterface
    {
        $equipos = model(EquipoModel::class);
        $listUrl = site_url($this->catalogBase());

        $row = $equipos->find($id);

        if ($row === null) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(404, 'Registro no encontrado.');
            }

            return redirect()->to($listUrl)->with('error', 'Registro no encontrado.');
        }

        if ($this->isInstalacionCatalog()) {
            if (((int) ($row['is_instalacion'] ?? 0)) !== 1 || ((int) ($row['is_cctv'] ?? 0)) !== 0) {
                if ($this->wantsConfigCreateModal()) {
                    return $this->respondCatalogDeleteFailure(403, 'Este registro no pertenece a Equipos de red.');
                }

                return redirect()->to($listUrl)->with('error', 'Este registro no pertenece a Equipos de red.');
            }
        } elseif ($this->isWifiCatalog()) {
            if (((int) ($row['is_repetidor'] ?? 0)) !== 1
                || ((int) ($row['is_instalacion'] ?? 0)) !== 0
                || ((int) ($row['is_cctv'] ?? 0)) !== 0) {
                if ($this->wantsConfigCreateModal()) {
                    return $this->respondCatalogDeleteFailure(403, 'Este registro no pertenece al catálogo Wi‑Fi.');
                }

                return redirect()->to($listUrl)->with('error', 'Este registro no pertenece al catálogo Wi‑Fi.');
            }
        } elseif ($this->isCctvCatalog()) {
            if (((int) ($row['is_cctv'] ?? 0)) !== 1
                || ((int) ($row['is_instalacion'] ?? 0)) !== 0
                || ((int) ($row['is_repetidor'] ?? 0)) !== 0) {
                if ($this->wantsConfigCreateModal()) {
                    return $this->respondCatalogDeleteFailure(403, 'Este registro no pertenece a Equipos CCTV.');
                }

                return redirect()->to($listUrl)->with('error', 'Este registro no pertenece a Equipos CCTV.');
            }
        } elseif (((int) ($row['is_instalacion'] ?? 0)) === 1) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(403, 'Este registro pertenece a Equipos de red.');
            }

            return redirect()->to(site_url('admin/configuracion/equipos-instalacion'))->with(
                'error',
                'Este registro pertenece a Equipos de red.'
            );
        } elseif (((int) ($row['is_cctv'] ?? 0)) === 1) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(403, 'Este registro pertenece a Equipos CCTV.');
            }

            return redirect()->to(site_url('admin/configuracion/equipos-cctv'))->with(
                'error',
                'Este registro pertenece a Equipos CCTV.'
            );
        } elseif (((int) ($row['is_repetidor'] ?? 0)) === 1) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(403, 'Este registro es repetidor Wi‑Fi; elimínalo desde Equipos WiFi.');
            }

            return redirect()->to(site_url('admin/configuracion/equipos-wifi'))->with(
                'error',
                'Este registro es repetidor Wi‑Fi. Elimínalo desde Configuración → Equipos WiFi.'
            );
        }

        $this->deleteUploadedEquipoIconIfManaged((string) ($row['icon_svg'] ?? ''));

        $equipos->delete($id);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogDeleteSuccess('Equipo eliminado.');
        }

        return redirect()->to($listUrl)->with('message', 'Equipo eliminado.');
    }

    /**
     * @param array<string, list<string>|string> $errors
     * @return array<string, mixed>
     */
    private function equipoFormViewData(
        string $formAction,
        string $name,
        string $iconSvg,
        string $activeVal,
        string $isRepetidorVal,
        array $errors,
        string $deleteUrl,
        string $deleteName
    ): array {
        return [
            'formAction'        => $formAction,
            'name'              => $name,
            'iconSvg'           => $iconSvg,
            'activeVal'         => $activeVal,
            'isRepetidor'       => $isRepetidorVal === '1' ? '1' : '0',
            'wifiCatalogOnly'   => $this->isWifiCatalog(),
            'cctvCatalogOnly'   => $this->isCctvCatalog(),
            'posCatalogOnly'    => $this->isPosCatalog(),
            'redCatalogOnly'    => $this->isInstalacionCatalog(),
            'estatus_hint'      => '',
            'errors'            => $errors,
            'deleteUrl'         => $deleteUrl,
            'deleteName'        => $deleteName,
        ];
    }

    private function postIsRepetidorAsInt(): int
    {
        if ($this->isWifiCatalog()) {
            return 1;
        }
        if ($this->isCctvCatalog()) {
            return 0;
        }
        if ($this->isPosCatalog()) {
            return 0;
        }
        if ($this->isInstalacionCatalog()) {
            return 0;
        }

        $v = $this->request->getPost('is_repetidor');

        return ($v === '1' || $v === 1 || $v === true) ? 1 : 0;
    }

    private function postIsInstalacionAsInt(): int
    {
        return $this->isInstalacionCatalog() ? 1 : 0;
    }

    private function postIsCctvAsInt(): int
    {
        return $this->isCctvCatalog() ? 1 : 0;
    }

    private function postIsRepetidorAsString(): string
    {
        return $this->postIsRepetidorAsInt() === 1 ? '1' : '0';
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
    private function consumeEquipoSvgUpload(?string $previousStoredIconSvg): array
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

        $name     = 'eq_' . bin2hex(random_bytes(16)) . '.svg';
        $destFull = $dir . DIRECTORY_SEPARATOR . $name;
        $relative = self::ICON_UPLOAD_DIR . '/' . $name;

        if (file_put_contents($destFull, $clean) === false) {
            return ['relative' => null, 'error' => 'No se pudo guardar el SVG.'];
        }

        $prev = $previousStoredIconSvg !== null ? trim(str_replace('\\', '/', $previousStoredIconSvg)) : '';
        if ($prev !== '' && $prev !== $relative) {
            $this->deleteUploadedEquipoIconIfManaged($prev);
        }

        return ['relative' => $relative, 'error' => null];
    }

    private function deleteUploadedEquipoIconIfManaged(string $stored): void
    {
        $stored = trim(str_replace('\\', '/', $stored));
        if ($stored === '' || ! preg_match('#^uploads/equipo-icons/([a-zA-Z0-9._-]+\.svg)$#i', $stored, $m)) {
            return;
        }

        $full = FCPATH . self::ICON_UPLOAD_DIR . DIRECTORY_SEPARATOR . $m[1];
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
