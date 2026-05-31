<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\SiteManagerModel;
use CodeIgniter\HTTP\ResponseInterface;

class SiteManagersController extends BaseController
{
    public function index(): string
    {
        $rows = model(SiteManagerModel::class)->orderBy('name', 'ASC')->findAll();

        return $this->viewWithLayout('catalog/config_catalog_index', [
            'title'          => 'Responsables',
            'rows'           => $rows,
            'basePath'       => 'admin/configuracion/responsables',
            'newModalTitle'  => 'Nuevo responsable',
            'editModalTitle' => 'Editar responsable',
        ]);
    }

    public function create(): string
    {
        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_name_active_form', [
                'formAction'   => site_url('admin/configuracion/responsables/nuevo'),
                'name'         => '',
                'activeVal'    => '1',
                'estatus_hint' => 'Los inactivos no aparecen en el alta de proyectos.',
                'errors'       => [],
            ]);
        }

        return $this->viewWithLayout('catalog/site_managers_form', [
            'title'        => 'Nuevo responsable',
            'site_manager' => null,
        ]);
    }

    public function store(): ResponseInterface
    {
        $rules = [
            'name' => 'required|min_length[2]|max_length[191]',
        ];

        if (! $this->validate($rules)) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_name_active_form', [
                    'formAction'   => site_url('admin/configuracion/responsables/nuevo'),
                    'name'         => (string) $this->request->getPost('name'),
                    'activeVal'    => (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    'estatus_hint' => 'Los inactivos no aparecen en el alta de proyectos.',
                    'errors'       => $this->validator->getErrors(),
                ]);

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        model(SiteManagerModel::class)->insert([
            'name'   => $this->request->getPost('name'),
            'active' => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Responsable registrado.');
        }

        return redirect()->to(site_url('admin/configuracion/responsables'))->with('message', 'Responsable registrado.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $row = model(SiteManagerModel::class)->find($id);

        if ($row === null) {
            return redirect()->to(site_url('admin/configuracion/responsables'))->with('error', 'Registro no encontrado.');
        }

        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_name_active_form', [
                'formAction'   => site_url('admin/configuracion/responsables/' . $id . '/editar'),
                'name'         => (string) $row['name'],
                'activeVal'    => ((int) ($row['active'] ?? 1)) === 1 ? '1' : '0',
                'estatus_hint' => 'Los inactivos no aparecen en el alta de proyectos.',
                'errors'       => [],
                'deleteUrl'    => site_url('admin/configuracion/responsables/' . $id . '/eliminar'),
                'deleteName'   => (string) $row['name'],
            ]);
        }

        return redirect()->to(site_url('admin/configuracion/responsables'));
    }

    public function update(int $id): ResponseInterface
    {
        $managers = model(SiteManagerModel::class);

        if ($managers->find($id) === null) {
            return redirect()->to(site_url('admin/configuracion/responsables'))->with('error', 'Registro no encontrado.');
        }

        $rules = [
            'name' => 'required|min_length[2]|max_length[191]',
        ];

        if (! $this->validate($rules)) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_name_active_form', [
                    'formAction'   => site_url('admin/configuracion/responsables/' . $id . '/editar'),
                    'name'         => (string) $this->request->getPost('name'),
                    'activeVal'    => (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    'estatus_hint' => 'Los inactivos no aparecen en el alta de proyectos.',
                    'errors'       => $this->validator->getErrors(),
                    'deleteUrl'    => site_url('admin/configuracion/responsables/' . $id . '/eliminar'),
                    'deleteName'   => (string) $this->request->getPost('name'),
                ]);

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $managers->update($id, [
            'name'   => $this->request->getPost('name'),
            'active' => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Responsable actualizado.');
        }

        return redirect()->to(site_url('admin/configuracion/responsables'))->with('message', 'Responsable actualizado.');
    }

    public function delete(int $id): ResponseInterface
    {
        $managers = model(SiteManagerModel::class);
        $listUrl  = site_url('admin/configuracion/responsables');

        if ($managers->find($id) === null) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(404, 'Registro no encontrado.');
            }

            return redirect()->to($listUrl)->with('error', 'Registro no encontrado.');
        }

        if ($managers->isInUse($id)) {
            $err = 'No se puede eliminar: hay proyectos que usan este responsable.';
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(422, $err);
            }

            return redirect()->to($listUrl)->with('error', $err);
        }

        $managers->delete($id);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogDeleteSuccess('Responsable eliminado.');
        }

        return redirect()->to($listUrl)->with('message', 'Responsable eliminado.');
    }
}
