<?php

declare(strict_types=1);

namespace App\Controllers;

/**
 * Catálogo de equipos repetidor (Wi‑Fi en el plano); misma tabla y lógica que {@see EquiposController}
 * con filtro {@code is_repetidor = 1} y {@code is_instalacion = 0} (no mezcla con instalación).
 */
class EquiposWifiController extends EquiposController
{
    protected function catalogBase(): string
    {
        return 'admin/configuracion/equipos-wifi';
    }

    protected function isWifiCatalog(): bool
    {
        return true;
    }
}
