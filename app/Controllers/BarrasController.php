<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\BarraModel;
use CodeIgniter\HTTP\ResponseInterface;

class BarrasController extends BaseController
{
    private const BASE = 'admin/configuracion/barras';

    private const DEFAULT_COLOR = '#475569';

    public function index(): string
    {
        return $this->viewWithLayout('catalog/config_catalog_index', [
            'title'            => 'Barras',
            'rows'             => model(BarraModel::class)->orderBy('name', 'ASC')->findAll(),
            'basePath'         => self::BASE,
            'newModalTitle'    => 'Nueva barra',
            'editModalTitle'   => 'Editar barra',
            'newButtonTitle'   => 'Nueva',
            'showIconColumn'   => true,
            'iconColumnHeader' => 'Color',
        ]);
    }

    public function create(): string
    {
        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_barra_form', $this->barraFormViewData(
                site_url('admin/configuracion/barras/nuevo'),
                '',
                self::DEFAULT_COLOR,
                '1',
                [],
                '',
                ''
            ));
        }

        return $this->viewWithLayout('catalog/barras_form', [
            'title'  => 'Nueva barra',
            'barra'  => null,
        ]);
    }

    public function store(): ResponseInterface
    {
        if (! $this->validateColorForm()) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_barra_form', $this->barraFormViewData(
                    site_url('admin/configuracion/barras/nuevo'),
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

        model(BarraModel::class)->insert([
            'name'           => $this->request->getPost('name'),
            'color'          => $this->normalizeColorPost(),
            'icon_bootstrap' => null,
            'icon_svg'       => null,
            'active'         => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Barra registrada.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Barra registrada.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $row = model(BarraModel::class)->find($id);

        if ($row === null) {
            return redirect()->to(site_url(self::BASE))->with('error', 'Registro no encontrado.');
        }

        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_barra_form', $this->barraFormViewData(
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
        $barras = model(BarraModel::class);

        $rowBefore = $barras->find($id);

        if ($rowBefore === null) {
            return redirect()->to(site_url(self::BASE))->with('error', 'Registro no encontrado.');
        }

        if (! $this->validateColorForm()) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_barra_form', $this->barraFormViewData(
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

        $barras->update($id, [
            'name'           => $this->request->getPost('name'),
            'color'          => $this->normalizeColorPost(),
            'icon_bootstrap' => null,
            'icon_svg'       => null,
            'active'         => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Barra actualizada.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Barra actualizada.');
    }

    public function delete(int $id): ResponseInterface
    {
        $barras  = model(BarraModel::class);
        $listUrl = site_url(self::BASE);

        $row = $barras->find($id);

        if ($row === null) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(404, 'Registro no encontrado.');
            }

            return redirect()->to($listUrl)->with('error', 'Registro no encontrado.');
        }

        $this->deleteLegacyUploadedIconIfAny((string) ($row['icon_svg'] ?? ''));

        $barras->delete($id);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogDeleteSuccess('Barra eliminada.');
        }

        return redirect()->to($listUrl)->with('message', 'Barra eliminada.');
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

    private function deleteLegacyUploadedIconIfAny(string $stored): void
    {
        $stored = trim(str_replace('\\', '/', $stored));
        if ($stored === '' || ! preg_match('#^uploads/barra-icons/([a-zA-Z0-9._-]+\.svg)$#i', $stored, $m)) {
            return;
        }

        $full = FCPATH . 'uploads/barra-icons/' . $m[1];
        if (is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * @param array<string, list<string>|string> $errors
     *
     * @return array<string, mixed>
     */
    private function barraFormViewData(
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
            'formAction'    => $formAction,
            'name'          => $name,
            'color'         => strtolower($c),
            'activeVal'     => $activeVal,
            'estatus_hint'  => '',
            'errors'        => $errors,
            'deleteUrl'     => $deleteUrl,
            'deleteName'    => $deleteName,
        ];
    }
}
