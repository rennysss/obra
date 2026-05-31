<?php

declare(strict_types=1);

namespace App\Libraries;

use App\Models\PlanPlacementModel;
use App\Models\ProjectModel;

/**
 * Calcula el avance global del proyecto (progress_percent) a partir de las colocaciones del plano.
 *
 * Reglas de negocio:
 * - 5 % si existen barras dibujadas (barra o barra_forma).
 * - 5 % si hay al menos un equipo CCTV colocado (equipo_instalacion con equipo_is_cctv).
 * - 5 % si hay al menos un equipo de red/POS colocado (equipo sin repetidor).
 * - 5 % si hay al menos un equipo Wi‑Fi/repetidor colocado.
 * - Hasta 80 % adicionales según la proporción de piezas «cableado listo» (meta cableado_done)
 *   entre CCTV, Wi‑Fi y equipos de red; cada pieza cuenta como un nodo.
 */
final class ObraCableadoProgress
{
    private const MILESTONE_BARRAS = 5;

    private const MILESTONE_CCTV = 5;

    private const MILESTONE_RED = 5;

    private const MILESTONE_WIFI = 5;

    private const CABLEADO_POOL = 80;

    /**
     * @param  list<array<string, mixed>> $placementRows Filas de plan_placements (meta ya como arreglo si aplica).
     * @return array{percent: int, milestones: int, total_nodes: int, done_nodes: int, flags: array{pos: int, wifi: int, cctv: int}}
     */
    public static function computeFromPlacementRows(array $placementRows): array
    {
        $hasBarras = false;
        $hasCctv   = false;
        $hasRed    = false;
        $hasWifi   = false;

        $redTotal = $redDone = 0;
        $wfTotal  = $wfDone  = 0;
        $cvTotal  = $cvDone  = 0;

        foreach ($placementRows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $itemType = strtolower(trim((string) ($row['item_type'] ?? '')));
            $meta     = self::metaToArray($row['meta'] ?? null);

            if ($itemType === 'barra' || $itemType === 'barra_forma') {
                $hasBarras = true;
            }

            if ($itemType === 'equipo') {
                $isRep = (int) ($meta['equipo_is_repetidor'] ?? 0) === 1;
                $done  = (int) ($meta['cableado_done'] ?? 0) === 1;
                if ($isRep) {
                    $hasWifi = true;
                    $wfTotal++;
                    if ($done) {
                        $wfDone++;
                    }
                } else {
                    $hasRed = true;
                    $redTotal++;
                    if ($done) {
                        $redDone++;
                    }
                }
            } elseif ($itemType === 'equipo_instalacion' && (int) ($meta['equipo_is_cctv'] ?? 0) === 1) {
                $hasCctv = true;
                $cvTotal++;
                if ((int) ($meta['cableado_done'] ?? 0) === 1) {
                    $cvDone++;
                }
            }
        }

        $milestones = 0;
        if ($hasBarras) {
            $milestones += self::MILESTONE_BARRAS;
        }
        if ($hasCctv) {
            $milestones += self::MILESTONE_CCTV;
        }
        if ($hasRed) {
            $milestones += self::MILESTONE_RED;
        }
        if ($hasWifi) {
            $milestones += self::MILESTONE_WIFI;
        }

        $totalNodes = $redTotal + $wfTotal + $cvTotal;
        $doneNodes  = $redDone + $wfDone + $cvDone;

        $cableadoPart = 0;
        if ($totalNodes > 0) {
            $cableadoPart = (int) round(self::CABLEADO_POOL * $doneNodes / $totalNodes);
        }

        $percent = min(100, $milestones + $cableadoPart);

        $flagsPos  = $redTotal > 0 && $redDone === $redTotal ? 1 : 0;
        $flagsWifi = $wfTotal > 0 && $wfDone === $wfTotal ? 1 : 0;
        $flagsCctv = $cvTotal > 0 && $cvDone === $cvTotal ? 1 : 0;

        return [
            'percent'      => $percent,
            'milestones'   => $milestones,
            'total_nodes'  => $totalNodes,
            'done_nodes'   => $doneNodes,
            'flags'        => [
                'pos'  => $flagsPos,
                'wifi' => $flagsWifi,
                'cctv' => $flagsCctv,
            ],
        ];
    }

    /**
     * Persiste el avance usando filas ya cargadas (evita un SELECT extra tras guardar colocaciones).
     *
     * @param  list<array<string, mixed>> $placementRows
     */
    public static function persistFromPlacementRows(int $projectId, array $placementRows): int
    {
        if ($projectId <= 0) {
            return 0;
        }

        $bundle = self::computeFromPlacementRows($placementRows);
        $pct    = (int) $bundle['percent'];
        $flags  = $bundle['flags'];

        model(ProjectModel::class)->update($projectId, [
            'progress_percent'   => $pct,
            'cableado_done_pos'  => $flags['pos'],
            'cableado_done_wifi' => $flags['wifi'],
            'cableado_done_cctv' => $flags['cctv'],
        ]);

        return $pct;
    }

    /**
     * Recalcula y persiste progress_percent (y banderas legacy cableado_done_*) en projects.
     */
    public static function syncProjectProgressPercent(int $projectId): int
    {
        if ($projectId <= 0) {
            return 0;
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = model(PlanPlacementModel::class)->where('project_id', $projectId)->orderBy('id', 'ASC')->findAll();

        return self::persistFromPlacementRows($projectId, $rows);
    }

    /**
     * @return array<string, mixed>
     */
    private static function metaToArray(mixed $meta): array
    {
        if (is_array($meta)) {
            return $meta;
        }

        if (is_string($meta) && $meta !== '') {
            try {
                $decoded = json_decode($meta, true, 512, JSON_THROW_ON_ERROR);

                return is_array($decoded) ? $decoded : [];
            } catch (\Throwable) {
                return [];
            }
        }

        return [];
    }
}
