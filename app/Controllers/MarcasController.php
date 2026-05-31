<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\MarcaModel;
use CodeIgniter\HTTP\ResponseInterface;

class MarcasController extends BaseController
{
    private const BASE = 'admin/configuracion/marcas';

    private const HINT = 'Las marcas inactivas no aparecen en el alta de proyectos.';

    public function index(): string
    {
        $rows = model(MarcaModel::class)->orderBy('name', 'ASC')->findAll();

        return $this->viewWithLayout('catalog/config_catalog_index', [
            'title'            => 'Marcas',
            'rows'             => $rows,
            'basePath'         => self::BASE,
            'newModalTitle'    => 'Nueva marca',
            'editModalTitle'   => 'Editar marca',
            'rowLabelColumn'   => 'Marca',
            'newButtonTitle'   => 'Nueva',
        ]);
    }

    public function create(): string
    {
        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_name_active_form', [
                'formAction'     => site_url(self::BASE . '/nuevo'),
                'name'           => '',
                'activeVal'      => '1',
                'estatus_hint'   => self::HINT,
                'errors'         => [],
                'nameFieldLabel' => 'Marca',
            ]);
        }

        return $this->viewWithLayout('catalog/marcas_form', [
            'title' => 'Nueva marca',
            'marca' => null,
        ]);
    }

    public function store(): ResponseInterface
    {
        $rules = ['name' => 'required|min_length[2]|max_length[191]'];

        if (! $this->validate($rules)) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_name_active_form', [
                    'formAction'     => site_url(self::BASE . '/nuevo'),
                    'name'           => (string) $this->request->getPost('name'),
                    'activeVal'      => (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    'estatus_hint'   => self::HINT,
                    'errors'         => $this->validator->getErrors(),
                    'nameFieldLabel' => 'Marca',
                ]);

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        model(MarcaModel::class)->insert([
            'name'   => $this->request->getPost('name'),
            'active' => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Marca registrada.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Marca registrada.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $row = model(MarcaModel::class)->find($id);

        if ($row === null) {
            return redirect()->to(site_url(self::BASE))->with('error', 'Registro no encontrado.');
        }

        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_name_active_form', [
                'formAction'     => site_url(self::BASE . '/' . $id . '/editar'),
                'name'           => (string) $row['name'],
                'activeVal'      => ((int) ($row['active'] ?? 1)) === 1 ? '1' : '0',
                'estatus_hint'   => self::HINT,
                'errors'         => [],
                'deleteUrl'      => site_url(self::BASE . '/' . $id . '/eliminar'),
                'deleteName'     => (string) $row['name'],
                'nameFieldLabel' => 'Marca',
            ]);
        }

        return redirect()->to(site_url(self::BASE));
    }

    public function update(int $id): ResponseInterface
    {
        $marcas = model(MarcaModel::class);

        if ($marcas->find($id) === null) {
            return redirect()->to(site_url(self::BASE))->with('error', 'Registro no encontrado.');
        }

        $rules = ['name' => 'required|min_length[2]|max_length[191]'];

        if (! $this->validate($rules)) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_name_active_form', [
                    'formAction'     => site_url(self::BASE . '/' . $id . '/editar'),
                    'name'           => (string) $this->request->getPost('name'),
                    'activeVal'      => (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    'estatus_hint'   => self::HINT,
                    'errors'         => $this->validator->getErrors(),
                    'deleteUrl'      => site_url(self::BASE . '/' . $id . '/eliminar'),
                    'deleteName'     => (string) $this->request->getPost('name'),
                    'nameFieldLabel' => 'Marca',
                ]);

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $marcas->update($id, [
            'name'   => $this->request->getPost('name'),
            'active' => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Marca actualizada.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Marca actualizada.');
    }

    public function delete(int $id): ResponseInterface
    {
        $marcas  = model(MarcaModel::class);
        $listUrl = site_url(self::BASE);

        if ($marcas->find($id) === null) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(404, 'Registro no encontrado.');
            }

            return redirect()->to($listUrl)->with('error', 'Registro no encontrado.');
        }

        if ($marcas->isInUse($id)) {
            $err = 'No se puede eliminar: hay proyectos que usan esta marca.';
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(422, $err);
            }

            return redirect()->to($listUrl)->with('error', $err);
        }

        $marcas->delete($id);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogDeleteSuccess('Marca eliminada.');
        }

        return redirect()->to($listUrl)->with('message', 'Marca eliminada.');
    }
}
