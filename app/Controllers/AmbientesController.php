<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AmbienteModel;
use CodeIgniter\HTTP\ResponseInterface;

class AmbientesController extends BaseController
{
    private const BASE = 'admin/configuracion/ambientes';

    public function index(): string
    {
        $rows = model(AmbienteModel::class)->orderBy('name', 'ASC')->findAll();

        return $this->viewWithLayout('catalog/config_catalog_index', [
            'title'          => 'Ambientes',
            'rows'           => $rows,
            'basePath'       => self::BASE,
            'newModalTitle'  => 'Nuevo ambiente',
            'editModalTitle' => 'Editar ambiente',
        ]);
    }

    public function create(): string
    {
        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_name_active_form', [
                'formAction'   => site_url('admin/configuracion/ambientes/nuevo'),
                'name'         => '',
                'activeVal'    => '1',
                'estatus_hint' => '',
                'errors'       => [],
            ]);
        }

        return $this->viewWithLayout('catalog/ambientes_form', [
            'title'    => 'Nuevo ambiente',
            'ambiente' => null,
        ]);
    }

    public function store(): ResponseInterface
    {
        $rules = ['name' => 'required|min_length[2]|max_length[191]'];

        if (! $this->validate($rules)) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_name_active_form', [
                    'formAction'   => site_url('admin/configuracion/ambientes/nuevo'),
                    'name'         => (string) $this->request->getPost('name'),
                    'activeVal'    => (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    'estatus_hint' => '',
                    'errors'       => $this->validator->getErrors(),
                ]);

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        model(AmbienteModel::class)->insert([
            'name'   => $this->request->getPost('name'),
            'active' => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Ambiente registrado.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Ambiente registrado.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $row = model(AmbienteModel::class)->find($id);

        if ($row === null) {
            return redirect()->to(site_url(self::BASE))->with('error', 'Registro no encontrado.');
        }

        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_name_active_form', [
                'formAction'   => site_url(self::BASE . '/' . $id . '/editar'),
                'name'         => (string) $row['name'],
                'activeVal'    => ((int) ($row['active'] ?? 1)) === 1 ? '1' : '0',
                'estatus_hint' => '',
                'errors'       => [],
                'deleteUrl'    => site_url(self::BASE . '/' . $id . '/eliminar'),
                'deleteName'   => (string) $row['name'],
            ]);
        }

        return redirect()->to(site_url(self::BASE));
    }

    public function update(int $id): ResponseInterface
    {
        $m = model(AmbienteModel::class);

        if ($m->find($id) === null) {
            return redirect()->to(site_url(self::BASE))->with('error', 'Registro no encontrado.');
        }

        $rules = ['name' => 'required|min_length[2]|max_length[191]'];

        if (! $this->validate($rules)) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_name_active_form', [
                    'formAction'   => site_url(self::BASE . '/' . $id . '/editar'),
                    'name'         => (string) $this->request->getPost('name'),
                    'activeVal'    => (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    'estatus_hint' => '',
                    'errors'       => $this->validator->getErrors(),
                    'deleteUrl'    => site_url(self::BASE . '/' . $id . '/eliminar'),
                    'deleteName'   => (string) $this->request->getPost('name'),
                ]);

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $m->update($id, [
            'name'   => $this->request->getPost('name'),
            'active' => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Ambiente actualizado.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Ambiente actualizado.');
    }

    public function delete(int $id): ResponseInterface
    {
        $m       = model(AmbienteModel::class);
        $listUrl = site_url(self::BASE);

        if ($m->find($id) === null) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(404, 'Registro no encontrado.');
            }

            return redirect()->to($listUrl)->with('error', 'Registro no encontrado.');
        }

        $m->delete($id);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogDeleteSuccess('Ambiente eliminado.');
        }

        return redirect()->to($listUrl)->with('message', 'Ambiente eliminado.');
    }
}
