<?php

declare(strict_types=1);

namespace App\Controllers;

class ConfiguracionController extends BaseController
{
    public function index(): string
    {
        return $this->viewWithLayout('config/index', [
            'title' => 'Configuración',
        ]);
    }
}
