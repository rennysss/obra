<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\DuctTypeModel;
use CodeIgniter\HTTP\ResponseInterface;

class TiposDucteriaController extends BaseController
{
    private const BASE = 'admin/configuracion/tipos-ducteria';

    /** Color por defecto (naranja Tailwind 500) — coincide con el del catálogo. */
    private const DEFAULT_COLOR = '#F97316';

    public function index(): string
    {
        return $this->viewWithLayout('catalog/config_catalog_index', [
            'title'            => 'Material de ductería',
            'rows'             => model(DuctTypeModel::class)->orderBy('name', 'ASC')->findAll(),
            'basePath'         => self::BASE,
            'newModalTitle'    => 'Nuevo material de ductería',
            'editModalTitle'   => 'Editar material de ductería',
            'newButtonTitle'   => 'Nuevo',
            'showIconColumn'   => true,
            'iconColumnHeader' => 'Color',
        ]);
    }

    public function create(): string
    {
        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_ducteria_form', $this->ducteriaFormViewData(
                site_url('admin/configuracion/tipos-ducteria/nuevo'),
                '',
                self::DEFAULT_COLOR,
                '1',
                [],
                '',
                ''
            ));
        }

        return $this->viewWithLayout('catalog/tipos_ducteria_form', [
            'title' => 'Nuevo material de ductería',
            'tipo'  => null,
        ]);
    }

    public function store(): ResponseInterface
    {
        if (! $this->validateColorForm()) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_ducteria_form', $this->ducteriaFormViewData(
                    site_url('admin/configuracion/tipos-ducteria/nuevo'),
                    (string) $this->request->getPost('name'),
                    (string) $this->request->getPost('color'),
                    (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    $this->validator->getErrors(),
                    '',
                    ''
                ));

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        model(DuctTypeModel::class)->insert([
            'name'     => $this->request->getPost('name'),
            'color'    => $this->normalizeColorPost(),
            'icon_svg' => null,
            'active'   => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Material registrado.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Material registrado.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $row = model(DuctTypeModel::class)->find($id);

        if ($row === null) {
            return redirect()->to(site_url(self::BASE))->with('error', 'Registro no encontrado.');
        }

        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_ducteria_form', $this->ducteriaFormViewData(
                site_url(self::BASE . '/' . $id . '/editar'),
                (string) $row['name'],
                $this->colorFromRow($row),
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
        $m = model(DuctTypeModel::class);

        $rowBefore = $m->find($id);

        if ($rowBefore === null) {
            return redirect()->to(site_url(self::BASE))->with('error', 'Registro no encontrado.');
        }

        if (! $this->validateColorForm()) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_ducteria_form', $this->ducteriaFormViewData(
                    site_url(self::BASE . '/' . $id . '/editar'),
                    (string) $this->request->getPost('name'),
                    (string) $this->request->getPost('color'),
                    (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    $this->validator->getErrors(),
                    site_url(self::BASE . '/' . $id . '/eliminar'),
                    (string) $this->request->getPost('name')
                ));

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->deleteLegacyUploadedIconIfAny((string) ($rowBefore['icon_svg'] ?? ''));

        $m->update($id, [
            'name'     => $this->request->getPost('name'),
            'color'    => $this->normalizeColorPost(),
            'icon_svg' => null,
            'active'   => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Material actualizado.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Material actualizado.');
    }

    public function delete(int $id): ResponseInterface
    {
        $m       = model(DuctTypeModel::class);
        $listUrl = site_url(self::BASE);

        $row = $m->find($id);

        if ($row === null) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(404, 'Registro no encontrado.');
            }

            return redirect()->to($listUrl)->with('error', 'Registro no encontrado.');
        }

        $this->deleteLegacyUploadedIconIfAny((string) ($row['icon_svg'] ?? ''));

        $m->delete($id);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogDeleteSuccess('Material eliminado.');
        }

        return redirect()->to($listUrl)->with('message', 'Material eliminado.');
    }

    private function validateColorForm(): bool
    {
        return $this->validate([
            'name'  => 'required|min_length[2]|max_length[191]',
            'color' => 'required|regex_match[/^#[0-9A-Fa-f]{6}$/]',
        ]);
    }

    private function normalizeColorPost(): string
    {
        $c = trim((string) $this->request->getPost('color'));
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $c) === 1) {
            return strtolower($c);
        }

        return self::DEFAULT_COLOR;
    }

    /** @param array<string, mixed> $row */
    private function colorFromRow(array $row): string
    {
        $c = trim((string) ($row['color'] ?? ''));

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $c) === 1 ? strtolower($c) : self::DEFAULT_COLOR;
    }

    /** Limpia SVGs heredados subidos previamente al servidor (catálogo ya no maneja imágenes). */
    private function deleteLegacyUploadedIconIfAny(string $stored): void
    {
        $stored = trim(str_replace('\\', '/', $stored));
        if ($stored === '' || ! preg_match('#^uploads/duct-type-icons/([a-zA-Z0-9._-]+\.svg)$#i', $stored, $m)) {
            return;
        }

        $full = FCPATH . 'uploads/duct-type-icons/' . $m[1];
        if (is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * @param array<string, list<string>|string> $errors
     *
     * @return array<string, mixed>
     */
    private function ducteriaFormViewData(
        string $formAction,
        string $name,
        string $colorHex,
        string $activeVal,
        array $errors,
        string $deleteUrl,
        string $deleteName
    ): array {
        $c = trim($colorHex);
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $c) !== 1) {
            $c = self::DEFAULT_COLOR;
        }

        return [
            'formAction'   => $formAction,
            'name'         => $name,
            'color'        => strtolower($c),
            'activeVal'    => $activeVal,
            'estatus_hint' => '',
            'errors'       => $errors,
            'deleteUrl'    => $deleteUrl,
            'deleteName'   => $deleteName,
        ];
    }
}
