<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ProjectTypeModel;
use CodeIgniter\HTTP\ResponseInterface;

class TiposProyectoController extends BaseController
{
    private const BASE = 'admin/configuracion/tipos-proyecto';

    public function index(): string
    {
        return $this->viewWithLayout('catalog/config_catalog_index', [
            'title'          => 'Tipos de proyectos',
            'rows'           => model(ProjectTypeModel::class)->orderBy('name', 'ASC')->findAll(),
            'basePath'       => self::BASE,
            'newModalTitle'  => 'Nuevo tipo de proyecto',
            'editModalTitle' => 'Editar tipo de proyecto',
        ]);
    }

    public function create(): string
    {
        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_name_active_form', [
                'formAction'   => site_url('admin/configuracion/tipos-proyecto/nuevo'),
                'name'         => '',
                'activeVal'    => '1',
                'estatus_hint' => '',
                'errors'       => [],
            ]);
        }

        return $this->viewWithLayout('catalog/tipos_proyecto_form', [
            'title' => 'Nuevo tipo de proyecto',
            'tipo'  => null,
        ]);
    }

    public function store(): ResponseInterface
    {
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[191]'])) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_name_active_form', [
                    'formAction'   => site_url('admin/configuracion/tipos-proyecto/nuevo'),
                    'name'         => (string) $this->request->getPost('name'),
                    'activeVal'    => (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    'estatus_hint' => '',
                    'errors'       => $this->validator->getErrors(),
                ]);

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        model(ProjectTypeModel::class)->insert([
            'name'   => $this->request->getPost('name'),
            'active' => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Tipo registrado.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Tipo registrado.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $row = model(ProjectTypeModel::class)->find($id);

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
        $m = model(ProjectTypeModel::class);

        if ($m->find($id) === null) {
            return redirect()->to(site_url(self::BASE))->with('error', 'Registro no encontrado.');
        }

        if (! $this->validate(['name' => 'required|min_length[2]|max_length[191]'])) {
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
            return $this->respondCatalogCreateSuccess('Tipo actualizado.');
        }

        return redirect()->to(site_url(self::BASE))->with('message', 'Tipo actualizado.');
    }

    public function delete(int $id): ResponseInterface
    {
        $m       = model(ProjectTypeModel::class);
        $listUrl = site_url(self::BASE);

        if ($m->find($id) === null) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(404, 'Registro no encontrado.');
            }

            return redirect()->to($listUrl)->with('error', 'Registro no encontrado.');
        }

        $m->delete($id);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogDeleteSuccess('Tipo eliminado.');
        }

        return redirect()->to($listUrl)->with('message', 'Tipo eliminado.');
    }
}
