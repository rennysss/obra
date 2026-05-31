<?php

declare(strict_types=1);

namespace App\Controllers;

/**
 * Catálogo «Equipos CCTV» (cámaras / vídeo en plano): misma tabla y UI que {@see EquiposController}
 * con {@code is_cctv = 1} y sin repetidor ni instalación genérica.
 */
class EquiposCCTVController extends EquiposController
{
    protected function catalogBase(): string
    {
        return 'admin/configuracion/equipos-cctv';
    }

    protected function isCctvCatalog(): bool
    {
        return true;
    }
}
