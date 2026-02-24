<body class="g-sidenav-show bg-gray-100">
<main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
  <div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h5 class="mb-0">Laporan Keuangan</h5>
        <p class="text-xs text-secondary mb-0">Laporan Keuangan Harian, Bulanan, dan Tahunan</p>
      </div>
    </div>
    <?php
      $selectedDate = $date ?: date('Y-m-d');
    ?>
    <div class="card mb-3">
      <div class="card-body">
        <?php
          $monthNames = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
          $displayDate = '';
          if ($type === 'daily') {
              $ts = strtotime($selectedDate);
              $displayDate = $ts ? date('d M Y',$ts) : $selectedDate;
          } elseif ($type === 'monthly') {
              $displayDate = '01 '.$monthNames[$month].' '.$year;
          } else {
              $displayDate = (string) $year;
          }
        ?>
        <div class="row g-3">
          <div class="col-lg-8 col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div>
                <h6 class="mb-0">Grafik Penjualan</h6>
                <p class="text-xs text-secondary mb-0">Pendapatan vs Pengeluaran</p>
              </div>
              <div class="d-flex align-items-center gap-2">
                <div>
                  <label class="text-xs mb-1">Periode</label>
                  <select id="reportChartScope" class="form-select form-select-sm">
                    <option value="daily" <?= $type === 'daily' ? 'selected' : '' ?>>Harian</option>
                    <option value="monthly" <?= $type === 'monthly' ? 'selected' : '' ?>>Bulanan</option>
                    <option value="yearly" <?= $type === 'yearly' ? 'selected' : '' ?>>Tahunan</option>
                  </select>
                </div>
                <div>
                  <label class="text-xs mb-1">Tipe Grafik</label>
                  <select id="reportChartType" class="form-select form-select-sm">
                    <option value="line">Garis</option>
                    <option value="bar">Batang</option>
                    <option value="pie">Pie</option>
                  </select>
                </div>
              </div>
            </div>
            <div class="chart">
              <canvas id="reportChart" class="chart-canvas" height="260"></canvas>
            </div>
          </div>
          <div class="col-lg-4 col-md-12">
            <div class="border rounded p-3 h-100">
              <h6 class="mb-2">Ringkasan</h6>
              <p class="text-xs text-secondary mb-1">Jenis laporan: <?= ucfirst($type) ?></p>
              <p class="text-xs text-secondary mb-1">Periode: <?= $displayDate ?></p>
              <hr class="horizontal dark my-2">
              <p class="text-xs text-secondary mb-1">Total Pendapatan Harian</p>
              <h6 class="mb-2">Rp <?= number_format((float)($summaryDaily['total_income'] ?? 0),0,',','.') ?></h6>
              <p class="text-xs text-secondary mb-1">Total Pengeluaran Harian</p>
              <h6 class="mb-2">Rp <?= number_format((float)($summaryDaily['total_expense'] ?? 0),0,',','.') ?></h6>
              <hr class="horizontal dark my-2">
              <p class="text-xs text-secondary mb-1">Total Pendapatan Bulanan</p>
              <h6 class="mb-2">Rp <?= number_format((float)($summaryMonthly['total_income'] ?? 0),0,',','.') ?></h6>
              <p class="text-xs text-secondary mb-1">Total Pengeluaran Bulanan</p>
              <h6 class="mb-0">Rp <?= number_format((float)($summaryMonthly['total_expense'] ?? 0),0,',','.') ?></h6>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="card mb-3">
      <div class="card-body">
        <form method="GET" action="/laporan-keuangan" class="row g-2 align-items-end" id="filterForm">
          <div class="col-md-3">
            <label class="form-label">Jenis Laporan</label>
            <select name="type" class="form-select" id="typeSelect">
              <option value="daily" <?= $type === 'daily' ? 'selected' : '' ?>>Harian</option>
              <option value="monthly" <?= $type === 'monthly' ? 'selected' : '' ?>>Bulanan</option>
              <option value="yearly" <?= $type === 'yearly' ? 'selected' : '' ?>>Tahunan</option>
            </select>
          </div>
          <div class="col-md-3" id="dateWrapper">
            <label class="form-label">Tanggal</label>
            <input type="date" name="date" class="form-control" value="<?= $selectedDate ?>">
          </div>
          <div class="col-md-3" id="yearWrapper">
            <label class="form-label">Tahun</label>
            <?php $curYear = (int) date('Y'); ?>
            <select name="year" class="form-select" id="yearSelect">
              <?php for($y = $curYear-5; $y <= $curYear+1; $y++): ?>
              <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-md-3" id="monthWrapper">
            <label class="form-label">Bulan</label>
            <?php
              $monthNames = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            ?>
            <select name="month" class="form-select" id="monthSelect">
              <?php for($m=1;$m<=12;$m++): ?>
              <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= $monthNames[$m] ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-md-3">
            <button type="submit" class="btn bg-gradient-dark w-100">Terapkan</button>
          </div>
        </form>
      </div>
    </div>
    <div class="card">
      <div class="card-body">
        <?php
          $monthNames = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
          $displayDate = '';
          if ($type === 'daily') {
              $ts = strtotime($selectedDate);
              $displayDate = $ts ? date('d M Y',$ts) : $selectedDate;
          } elseif ($type === 'monthly') {
              $displayDate = '01 '.$monthNames[$month].' '.$year;
          } else {
              $displayDate = (string) $year;
          }
        ?>
        <div class="table-responsive">
          <table class="table align-items-center mb-0">
            <thead>
              <tr>
                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-10">No</th>
                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-10">Date</th>
                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-10">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($type === 'daily'): ?>
                <?php
                  $rows = [];
                  if (isset($dataDaily) && is_array($dataDaily)) {
                      foreach ($dataDaily as $row) {
                          $rows[] = $row;
                      }
                  }
                  usort($rows,function($a,$b){
                      return strcmp($a['date'],$b['date']);
                  });
                ?>
                <?php if (count($rows) === 0): ?>
                  <tr>
                    <td class="align-middle text-sm" colspan="3">Tidak ada data harian</td>
                  </tr>
                <?php else: ?>
                  <?php $no = 1; ?>
                  <?php foreach ($rows as $row): ?>
                  <tr>
                    <td class="align-middle text-sm"><?= $no++ ?></td>
                    <td class="align-middle text-sm">
                      <?php
                        $ts = strtotime($row['date']);
                        echo $ts ? date('d M Y',$ts) : $row['date'];
                      ?>
                    </td>
                    <td class="align-middle">
                      <div class="d-flex gap-2">
                        <a href="/laporan-keuangan/cetak?type=daily&date=<?= $row['date'] ?>" target="_blank" class="btn btn-sm btn-outline-dark px-3">Print</a>
                        <a href="/laporan-keuangan/cetak?type=daily&date=<?= $row['date'] ?>&mode=pdf" target="_blank" class="btn btn-sm btn-outline-danger px-3">PDF</a>
                        <a href="/laporan-keuangan?type=daily&date=<?= $row['date'] ?>&export=excel" class="btn btn-sm btn-outline-success px-3">Excel</a>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              <?php elseif ($type === 'monthly'): ?>
              <tr>
                <td class="align-middle text-sm">1</td>
                <td class="align-middle text-sm"><?= $displayDate ?></td>
                <td class="align-middle">
                  <div class="d-flex gap-2">
                    <a href="/laporan-keuangan/cetak?type=monthly&year=<?= $year ?>&month=<?= $month ?>" target="_blank" class="btn btn-sm btn-outline-dark px-3">Print</a>
                    <a href="/laporan-keuangan/cetak?type=monthly&year=<?= $year ?>&month=<?= $month ?>&mode=pdf" target="_blank" class="btn btn-sm btn-outline-danger px-3">PDF</a>
                    <a href="/laporan-keuangan?type=monthly&year=<?= $year ?>&month=<?= $month ?>&export=excel" class="btn btn-sm btn-outline-success px-3">Excel</a>
                  </div>
                </td>
              </tr>
              <?php else: ?>
              <tr>
                <td class="align-middle text-sm">1</td>
                <td class="align-middle text-sm"><?= $displayDate ?></td>
                <td class="align-middle">
                  <div class="d-flex gap-2">
                    <a href="/laporan-keuangan/cetak?type=yearly&year=<?= $year ?>" target="_blank" class="btn btn-sm btn-outline-dark px-3">Print</a>
                    <a href="/laporan-keuangan/cetak?type=yearly&year=<?= $year ?>&mode=pdf" target="_blank" class="btn btn-sm btn-outline-danger px-3">PDF</a>
                    <a href="/laporan-keuangan?type=yearly&year=<?= $year ?>&export=excel" class="btn btn-sm btn-outline-success px-3">Excel</a>
                  </div>
                </td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        var typeSelect = document.getElementById('typeSelect');
        var dateWrapper = document.getElementById('dateWrapper');
        var monthWrapper = document.getElementById('monthWrapper');
        var yearWrapper = document.getElementById('yearWrapper');

        function updateFilterVisibility() {
          var t = typeSelect.value;
          if (t === 'daily') {
            dateWrapper.style.display = '';
            monthWrapper.style.display = 'none';
            yearWrapper.style.display = '';
          } else if (t === 'monthly') {
            dateWrapper.style.display = 'none';
            monthWrapper.style.display = '';
            yearWrapper.style.display = '';
          } else {
            dateWrapper.style.display = 'none';
            monthWrapper.style.display = 'none';
            yearWrapper.style.display = '';
          }
        }

        typeSelect.addEventListener('change', updateFilterVisibility);
        updateFilterVisibility();
      });
    </script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        var ctx = document.getElementById('reportChart');
        if (!ctx) return;
        var scopeSelect = document.getElementById('reportChartScope');
        var typeSelect = document.getElementById('reportChartType');
        var dailyLabels = <?= json_encode($chartDailyLabels ?? []) ?>;
        var dailyIncome = <?= json_encode($chartDailyIncome ?? []) ?>;
        var dailyExpense = <?= json_encode($chartDailyExpense ?? []) ?>;
        var monthlyLabels = <?= json_encode($chartMonthlyLabels ?? []) ?>;
        var monthlyIncome = <?= json_encode($chartMonthlyIncome ?? []) ?>;
        var monthlyExpense = <?= json_encode($chartMonthlyExpense ?? []) ?>;
        var yearlyLabels = <?= json_encode($chartYearlyLabels ?? []) ?>;
        var yearlyIncome = <?= json_encode($chartYearlyIncome ?? []) ?>;
        var yearlyExpense = <?= json_encode($chartYearlyExpense ?? []) ?>;

        function getData(scope) {
          if (scope === 'monthly') {
            return { labels: monthlyLabels, income: monthlyIncome, expense: monthlyExpense };
          }
          if (scope === 'yearly') {
            return { labels: yearlyLabels, income: yearlyIncome, expense: yearlyExpense };
          }
          return { labels: dailyLabels, income: dailyIncome, expense: dailyExpense };
        }

        var currentScope = scopeSelect ? scopeSelect.value : '<?= $type ?>';
        var currentType = typeSelect ? typeSelect.value : 'line';
        var baseColors = {
          income: '#2152ff',
          expense: '#f53939'
        };

        function buildConfig(chartType, scope) {
          var d = getData(scope);
          if (chartType === 'pie') {
            var totalIncome = d.income.reduce(function(a,b){ return a + (b || 0); },0);
            var totalExpense = d.expense.reduce(function(a,b){ return a + (b || 0); },0);
            return {
              type: 'pie',
              data: {
                labels: ['Pendapatan','Pengeluaran'],
                datasets: [{
                  data: [totalIncome, totalExpense],
                  backgroundColor: ['rgba(33,82,255,0.7)','rgba(245,57,57,0.7)'],
                  borderColor: ['#2152ff','#f53939'],
                  borderWidth: 1
                }]
              },
              options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                  legend: { position: 'bottom' }
                }
              }
            };
          }
          return {
            type: chartType,
            data: {
              labels: d.labels,
              datasets: [
                {
                  label: 'Pendapatan',
                  data: d.income,
                  backgroundColor: 'rgba(33,82,255,0.4)',
                  borderColor: baseColors.income,
                  borderWidth: 2,
                  fill: chartType === 'line',
                  tension: 0.3
                },
                {
                  label: 'Pengeluaran',
                  data: d.expense,
                  backgroundColor: 'rgba(245,57,57,0.3)',
                  borderColor: baseColors.expense,
                  borderWidth: 2,
                  fill: chartType === 'line',
                  tension: 0.3
                }
              ]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              scales: {
                y: {
                  beginAtZero: true,
                  ticks: {
                    callback: function (value) {
                      return 'Rp ' + value.toLocaleString('id-ID');
                    }
                  }
                }
              },
              plugins: {
                legend: { display: true }
              }
            }
          };
        }

        var config = buildConfig(currentType, currentScope);
        var chart = new Chart(ctx, config);

        if (scopeSelect) {
          scopeSelect.addEventListener('change', function () {
            currentScope = scopeSelect.value || 'daily';
            chart.destroy();
            chart = new Chart(ctx, buildConfig(currentType, currentScope));
          });
        }
        if (typeSelect) {
          typeSelect.addEventListener('change', function () {
            currentType = typeSelect.value || 'line';
            chart.destroy();
            chart = new Chart(ctx, buildConfig(currentType, currentScope));
          });
        }
      });
    </script>
  </div>
</main>
</body>
