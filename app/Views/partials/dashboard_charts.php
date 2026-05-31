<?php
/** @var list<string> $chart_ejecucion_labels */
/** @var list<int> $chart_ejecucion_data */
/** @var list<string> $chart_estado_labels */
/** @var list<int> $chart_estado_data */

$suffix = (string) ($chart_id_suffix ?? '');
$idAvance = 'chartAvanceEjecucion' . $suffix;
$idEstado = 'chartEstadosProyecto' . $suffix;
$compact  = ! empty($chart_compact);
?>
<div class="row g-3<?= $compact ? ' project-resumen-charts__grid' : ' mb-4' ?>">
    <div class="col-12<?= $compact ? '' : ' col-lg-7' ?>">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h2 class="<?= $compact ? 'h6' : 'h5' ?> mb-0">Avance de obras en ejecución</h2>
                <p class="text-muted small mb-0 mt-1">Porcentaje de avance por proyecto con estado «En ejecución».</p>
            </div>
            <div class="card-body">
                <?php if (($chart_ejecucion_labels ?? []) === []) : ?>
                    <p class="text-muted mb-0">No hay proyectos en ejecución.</p>
                <?php else : ?>
                    <div class="dashboard-chart-wrap dashboard-chart-wrap--bar">
                        <canvas id="<?= esc($idAvance, 'attr') ?>" aria-label="Gráfica de avance por proyecto"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-12<?= $compact ? '' : ' col-lg-5' ?>">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h2 class="<?= $compact ? 'h6' : 'h5' ?> mb-0">Proyectos por estado</h2>
                <p class="text-muted small mb-0 mt-1">Distribución de tus proyectos visibles.</p>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center dashboard-chart-wrap dashboard-chart-wrap--doughnut">
                <?php if (($chart_estado_total ?? 0) < 1) : ?>
                    <p class="text-muted mb-0 text-center px-2">Sin proyectos registrados.</p>
                <?php else : ?>
                    <div class="dashboard-chart-doughnut-inner w-100">
                        <canvas id="<?= esc($idEstado, 'attr') ?>" aria-label="Gráfica de proyectos por estado"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
