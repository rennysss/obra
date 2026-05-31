<?php
$suffix = (string) ($chart_id_suffix ?? '');
$idAvance = 'chartAvanceEjecucion' . $suffix;
$idEstado = 'chartEstadosProyecto' . $suffix;
?>
<script>
(function () {
  var mobileOnly = <?= ! empty($chart_init_mobile_only) ? 'true' : 'false' ?>;
  var mobileMq = window.matchMedia('(max-width: 767.98px)');

  function chartsAllowed() {
    return !mobileOnly || mobileMq.matches;
  }

  if (!chartsAllowed()) {
    return;
  }

  var teal = 'rgba(0, 172, 172, 0.85)';
  var labelsEj = <?= json_encode($chart_ejecucion_labels ?? [], JSON_UNESCAPED_UNICODE) ?>;
  var dataEj = <?= json_encode($chart_ejecucion_data ?? []) ?>;
  var labelsSt = <?= json_encode($chart_estado_labels ?? [], JSON_UNESCAPED_UNICODE) ?>;
  var dataSt = <?= json_encode($chart_estado_data ?? []) ?>;
  var idAvance = <?= json_encode($idAvance, JSON_UNESCAPED_UNICODE) ?>;
  var idEstado = <?= json_encode($idEstado, JSON_UNESCAPED_UNICODE) ?>;

  function truncateLabel(text, maxLen) {
    var s = String(text || '');
    return s.length > maxLen ? s.slice(0, maxLen - 1) + '…' : s;
  }

  var charts = [];

  if (typeof Chart !== 'undefined' && labelsEj.length) {
    var ctx = document.getElementById(idAvance);
    if (ctx) {
      var barChart = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labelsEj,
          datasets: [{
            label: 'Avance %',
            data: dataEj,
            backgroundColor: teal,
            borderColor: 'rgba(0, 172, 172, 1)',
            borderWidth: 1,
            borderRadius: 4,
            maxBarThickness: 22
          }]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            x: {
              min: 0,
              max: 100,
              ticks: { stepSize: 10, font: { size: 10 } },
              title: { display: true, text: 'Avance (%)', font: { size: 11 } },
              grid: { color: 'rgba(0,0,0,0.06)' }
            },
            y: {
              grid: { display: false },
              ticks: {
                font: { size: 10 },
                callback: function (value) {
                  var lbl = this.getLabelForValue(value);
                  return truncateLabel(lbl, window.innerWidth < 576 ? 18 : 28);
                }
              }
            }
          },
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: function (c) {
                  return 'Avance: ' + c.raw + '%';
                }
              }
            }
          }
        }
      });
      charts.push(barChart);
    }
  }

  if (typeof Chart !== 'undefined' && labelsSt.length) {
    var ctx2 = document.getElementById(idEstado);
    if (ctx2) {
      var colors = [
        'rgba(108, 117, 125, 0.75)',
        teal,
        'rgba(234, 179, 8, 0.85)',
        'rgba(34, 197, 94, 0.8)'
      ];
      var doughnutChart = new Chart(ctx2, {
        type: 'doughnut',
        data: {
          labels: labelsSt,
          datasets: [{
            data: dataSt,
            backgroundColor: colors,
            borderWidth: 2,
            borderColor: '#fff'
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: true,
          plugins: {
            legend: {
              position: 'bottom',
              labels: { boxWidth: 12, font: { size: 10 }, padding: 10 }
            }
          }
        }
      });
      charts.push(doughnutChart);
    }
  }

  function resizeCharts() {
    charts.forEach(function (ch) {
      if (ch && typeof ch.resize === 'function') {
        ch.resize();
      }
    });
  }

  window.addEventListener('resize', resizeCharts, { passive: true });
  window.addEventListener('orientationchange', function () {
    window.setTimeout(resizeCharts, 120);
  }, { passive: true });
})();
</script>
