<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ArchitectModel;
use CodeIgniter\HTTP\ResponseInterface;

class ArchitectsController extends BaseController
{
    public function index(): string
    {
        $rows = model(ArchitectModel::class)->orderBy('name', 'ASC')->findAll();

        return $this->viewWithLayout('catalog/config_catalog_index', [
            'title'          => 'Arquitectos',
            'rows'           => $rows,
            'basePath'       => 'admin/configuracion/arquitectos',
            'newModalTitle'  => 'Nuevo arquitecto',
            'editModalTitle' => 'Editar arquitecto',
        ]);
    }

    public function create(): string
    {
        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_name_active_form', [
                'formAction'   => site_url('admin/configuracion/arquitectos/nuevo'),
                'name'         => '',
                'activeVal'    => '1',
                'estatus_hint' => 'Los inactivos no aparecen en el alta de proyectos.',
                'errors'       => [],
            ]);
        }

        return $this->viewWithLayout('catalog/architects_form', [
            'title'     => 'Nuevo arquitecto',
            'architect' => null,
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
                    'formAction'   => site_url('admin/configuracion/arquitectos/nuevo'),
                    'name'         => (string) $this->request->getPost('name'),
                    'activeVal'    => (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    'estatus_hint' => 'Los inactivos no aparecen en el alta de proyectos.',
                    'errors'       => $this->validator->getErrors(),
                ]);

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        model(ArchitectModel::class)->insert([
            'name'   => $this->request->getPost('name'),
            'active' => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Arquitecto registrado.');
        }

        return redirect()->to(site_url('admin/configuracion/arquitectos'))->with('message', 'Arquitecto registrado.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $row = model(ArchitectModel::class)->find($id);

        if ($row === null) {
            return redirect()->to(site_url('admin/configuracion/arquitectos'))->with('error', 'Registro no encontrado.');
        }

        if ($this->wantsConfigCreateModal()) {
            return view('catalog/partials/modal_name_active_form', [
                'formAction'   => site_url('admin/configuracion/arquitectos/' . $id . '/editar'),
                'name'         => (string) $row['name'],
                'activeVal'    => ((int) ($row['active'] ?? 1)) === 1 ? '1' : '0',
                'estatus_hint' => 'Los inactivos no aparecen en el alta de proyectos.',
                'errors'       => [],
                'deleteUrl'    => site_url('admin/configuracion/arquitectos/' . $id . '/eliminar'),
                'deleteName'   => (string) $row['name'],
            ]);
        }

        return redirect()->to(site_url('admin/configuracion/arquitectos'));
    }

    public function update(int $id): ResponseInterface
    {
        $architects = model(ArchitectModel::class);

        if ($architects->find($id) === null) {
            return redirect()->to(site_url('admin/configuracion/arquitectos'))->with('error', 'Registro no encontrado.');
        }

        $rules = [
            'name' => 'required|min_length[2]|max_length[191]',
        ];

        if (! $this->validate($rules)) {
            if ($this->wantsConfigCreateModal()) {
                $html = view('catalog/partials/modal_name_active_form', [
                    'formAction'   => site_url('admin/configuracion/arquitectos/' . $id . '/editar'),
                    'name'         => (string) $this->request->getPost('name'),
                    'activeVal'    => (int) $this->request->getPost('active') === 1 ? '1' : '0',
                    'estatus_hint' => 'Los inactivos no aparecen en el alta de proyectos.',
                    'errors'       => $this->validator->getErrors(),
                    'deleteUrl'    => site_url('admin/configuracion/arquitectos/' . $id . '/eliminar'),
                    'deleteName'   => (string) $this->request->getPost('name'),
                ]);

                return $this->respondCatalogCreateValidation($html);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $architects->update($id, [
            'name'   => $this->request->getPost('name'),
            'active' => (int) $this->request->getPost('active') === 1 ? 1 : 0,
        ]);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogCreateSuccess('Arquitecto actualizado.');
        }

        return redirect()->to(site_url('admin/configuracion/arquitectos'))->with('message', 'Arquitecto actualizado.');
    }

    public function delete(int $id): ResponseInterface
    {
        $architects = model(ArchitectModel::class);
        $listUrl    = site_url('admin/configuracion/arquitectos');

        if ($architects->find($id) === null) {
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(404, 'Registro no encontrado.');
            }

            return redirect()->to($listUrl)->with('error', 'Registro no encontrado.');
        }

        if ($architects->isInUse($id)) {
            $err = 'No se puede eliminar: hay proyectos que usan este arquitecto.';
            if ($this->wantsConfigCreateModal()) {
                return $this->respondCatalogDeleteFailure(422, $err);
            }

            return redirect()->to($listUrl)->with('error', $err);
        }

        $architects->delete($id);

        if ($this->wantsConfigCreateModal()) {
            return $this->respondCatalogDeleteSuccess('Arquitecto eliminado.');
        }

        return redirect()->to($listUrl)->with('message', 'Arquitecto eliminado.');
    }
}
