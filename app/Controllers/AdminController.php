<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ProjectModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\ResponseInterface;

class AdminController extends BaseController
{
    public function quitarProyecto(): ResponseInterface
    {
        if (! $this->usesAdminShell()) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Sin permisos.');
        }

        session()->set('admin_selected_project_id', 0);
        session()->set('admin_skip_project_autoselect', true);

        $next = trim(str_replace('\\', '/', (string) $this->request->getGet('next')), '/');
        if (
            $next !== ''
            && preg_match('/\Aadmin\/configuracion(?:\/[a-z0-9\-]+)*\z/i', $next)
        ) {
            return redirect()->to(site_url($next));
        }

        return redirect()->to(site_url('projects'));
    }

    public function seleccionarProyecto(int $projectId): ResponseInterface
    {
        if (! $this->usesAdminShell()) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Sin permisos.');
        }

        $uid  = (int) $this->authUserId();
        $role = is_array($this->auth) ? (string) ($this->auth['role'] ?? '') : '';
        if (! model(ProjectModel::class)->userHasAccess($projectId, $uid, $role)) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Proyecto no válido.');
        }

        if (model(ProjectModel::class)->find($projectId) === null) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Proyecto no válido.');
        }

        session()->remove('admin_skip_project_autoselect');
        session()->set('admin_selected_project_id', $projectId);

        return redirect()->to(site_url('projects/' . $projectId));
    }

    public function perfil(): string|ResponseInterface
    {
        $uid = $this->authUserId();
        if ($uid === null) {
            return redirect()->to(site_url('login'));
        }

        $user = model(UserModel::class)->find($uid);

        if ($user === null) {
            return redirect()->to(site_url('logout'));
        }

        return $this->viewWithLayout('admin/perfil', [
            'title' => 'Perfil',
            'user'  => $user,
        ]);
    }

    public function updatePerfil(): ResponseInterface
    {
        $uid = $this->authUserId();
        if ($uid === null) {
            return redirect()->to(site_url('login'));
        }

        $users = model(UserModel::class);
        $row   = $users->find($uid);

        if ($row === null) {
            return redirect()->to(site_url('logout'));
        }

        $rules = [
            'name'  => 'required|min_length[2]|max_length[120]',
            'email' => "required|valid_email|is_unique[users.email,id,{$uid}]",
            'password' => 'permit_empty|min_length[8]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'name'  => (string) $this->request->getPost('name'),
            'email' => (string) $this->request->getPost('email'),
        ];

        $pwd = trim((string) $this->request->getPost('password'));
        if ($pwd !== '') {
            $data['password'] = password_hash($pwd, PASSWORD_DEFAULT);
        }

        $file = $this->request->getFile('avatar');
        if ($file !== null) {
            if (! $file->isValid()) {
                if ($file->getError() !== UPLOAD_ERR_NO_FILE) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        $this->mensajeErrorSubidaAvatar($file->getError()),
                    );
                }
            } elseif (! $file->hasMoved()) {
                $mime = strtolower((string) $file->getMimeType());
                $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/pjpeg'];
                if (! in_array($mime, $allowed, true)) {
                    return redirect()->back()->withInput()->with('error', 'La imagen debe ser JPG, PNG o WebP.');
                }
                if ($file->getSize() > 2_097_152) {
                    return redirect()->back()->withInput()->with('error', 'La imagen no puede superar 2 MB.');
                }

                $uploadDir = FCPATH . 'uploads/avatars/';
                if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0755, true) && ! is_dir($uploadDir)) {
                    return redirect()->back()->withInput()->with('error', 'No se pudo crear la carpeta public/uploads/avatars/.');
                }
                if (! is_writable($uploadDir)) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        'No hay permiso de escritura en public/uploads/avatars/. Revisa permisos de la carpeta.',
                    );
                }

                $newName = $file->getRandomName();
                try {
                    $file->move($uploadDir, $newName, true);
                } catch (HTTPException $e) {
                    log_message('error', 'Avatar upload: ' . $e->getMessage());

                    return redirect()->back()->withInput()->with(
                        'error',
                        'No se pudo guardar la imagen. Revisa permisos y espacio en disco.',
                    );
                }

                $old = (string) ($row['avatar'] ?? '');
                if ($old !== '' && str_starts_with($old, 'uploads/avatars/')) {
                    $oldPath = FCPATH . $old;
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }

                $data['avatar'] = 'uploads/avatars/' . $newName;
            }
        }

        $users->update($uid, $data);

        $fresh = $users->find($uid);
        if ($fresh !== null) {
            session()->set('auth', [
                'id'       => (int) $fresh['id'],
                'username' => (string) ($fresh['username'] ?? ''),
                'email'    => (string) $fresh['email'],
                'name'     => (string) $fresh['name'],
                'role'     => strtolower(trim((string) ($fresh['role'] ?? ''))),
                'avatar'   => (string) ($fresh['avatar'] ?? ''),
            ]);
        }

        return redirect()->to(site_url('perfil'))->with('message', 'Perfil actualizado.');
    }

    /** Mensaje breve para errores de subida del avatar (UPLOAD_ERR_*). */
    private function mensajeErrorSubidaAvatar(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La imagen supera el límite permitido por el servidor (sube upload_max_filesize y post_max_size en el hosting).',
            UPLOAD_ERR_PARTIAL => 'La subida quedó incompleta. Intenta de nuevo.',
            UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene carpeta temporal para subidas. Contacta al hosting.',
            UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir en disco (permisos o disco lleno).',
            default => 'No se pudo subir la imagen (error ' . $error . ').',
        };
    }
}
