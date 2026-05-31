<?php

declare(strict_types=1);

namespace App\Controllers;

/**
 * Catálogo «Equipos de red» (ruta equipos-instalacion): misma tabla y lógica que {@see EquiposController}
 * con filtro y persistencia en {@code is_instalacion = 1} (no se mezclan con equipos del plano).
 */
class EquiposInstalacionController extends EquiposController
{
    protected function catalogBase(): string
    {
        return 'admin/configuracion/equipos-instalacion';
    }

    protected function isInstalacionCatalog(): bool
    {
        return true;
    }
}
