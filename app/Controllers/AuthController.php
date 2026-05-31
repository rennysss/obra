<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ProjectModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class AuthController extends BaseController
{
    public function loginForm(): string
    {
        return view('auth/login', [
            'title'  => 'Acceso',
            'layout' => 'layouts/auth',
        ]);
    }

    public function loginAttempt(): ResponseInterface
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');

        $users = model(UserModel::class);
        $user  = $users->findActiveByEmail($email);

        if ($user === null || ! password_verify($password, $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Credenciales incorrectas.');
        }

        $roleKey = strtolower(trim((string) ($user['role'] ?? '')));

        session()->set('auth', [
            'id'       => (int) $user['id'],
            'username' => (string) ($user['username'] ?? ''),
            'email'    => (string) $user['email'],
            'name'     => (string) $user['name'],
            'role'     => $roleKey,
            'avatar'   => (string) ($user['avatar'] ?? ''),
        ]);

        $firstProjectId = 0;
        if ($roleKey === 'admin' || $roleKey === 'instalador') {
            session()->remove('admin_skip_project_autoselect');
            $uid            = (int) $user['id'];
            $projects       = model(ProjectModel::class)->forUser($uid, $roleKey);
            $firstProjectId = $projects !== [] ? (int) ($projects[0]['id'] ?? 0) : 0;
            if ($roleKey === 'admin' && $firstProjectId < 1) {
                $first = model(ProjectModel::class)->orderBy('id', 'ASC')->first();
                $firstProjectId = $first !== null ? (int) $first['id'] : 0;
            }
            session()->set('admin_selected_project_id', $firstProjectId);
        }

        if ($roleKey === 'instalador' && $firstProjectId > 0) {
            return redirect()->to(site_url('projects/' . $firstProjectId));
        }

        return redirect()->to(site_url('dashboard'));
    }

    public function logout(): ResponseInterface
    {
        session()->remove('auth');
        session()->remove('admin_selected_project_id');
        session()->remove('admin_skip_project_autoselect');

        return redirect()->to(site_url('login'));
    }
}
