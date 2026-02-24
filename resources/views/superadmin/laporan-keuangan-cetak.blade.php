<body onload="window.print()" class="bg-white">
<style>
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color:#000; }
  .report-table { border-collapse: collapse; width: 100%; }
  .report-table th,
  .report-table td { border: 1px solid #000; padding: 4px 6px; font-size: 11px; }
  .report-table th { background-color: #f2f2f2; }
  h4, h5, p { color:#000; }
  .text-center { text-align: center; }
</style>
<main class="main-content position-relative max-height-vh-100 h-100">
  <div class="container py-4">
    <div class="text-center mb-4">
      <?php if (isset($system) && $system && $system->systemlogo): ?>
      <?php
        if (isset($forPdf) && $forPdf) {
            $logoPath = public_path('storage/'.$system->systemlogo);
            $logoSrc = 'file://'.$logoPath;
        } else {
            $logoSrc = asset('storage/'.$system->systemlogo);
        }
      ?>
      <img src="<?= $logoSrc ?>" alt="Logo" style="height:60px;">
      <?php endif; ?>
      <h4 class="mt-2 mb-0"><?= isset($system->systemname) ? $system->systemname : 'Laporan Keuangan' ?></h4>
      <p class="mb-0 text-sm">
        <?php
          $monthNames = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
          $label = 'Laporan Keuangan';
          if (isset($type) && $type === 'daily') {
              $label = 'Laporan Keuangan Harian - '.($date ?? date('Y-m-d'));
          } elseif (isset($type) && $type === 'yearly') {
              $label = 'Laporan Keuangan Tahunan - '.$year;
          } else {
              $label = 'Laporan Keuangan Bulanan - '.$monthNames[$month].' '.$year;
          }
          echo $label;
        ?>
      </p>
    </div>
    <h5 class="mt-4 mb-2">Rincian Pendapatan</h5>
    <div class="table-responsive mb-4">
      <table class="report-table">
        <thead>
          <tr>
            <th>Lapangan</th>
            <th>Jumlah Jam</th>
            <th>Pendapatan (Rp)</th>
          </tr>
        </thead>
        <tbody>
          <?php if(isset($incomeDetails) && is_array($incomeDetails) && count($incomeDetails) > 0): ?>
            <?php foreach ($incomeDetails as $row): ?>
            <tr>
              <td><?= $row['fieldname'] ?></td>
              <td><?= number_format($row['hours'],1,',','.') ?> jam</td>
              <td>Rp <?= number_format($row['amount'],0,',','.') ?></td>
            </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="3" class="text-center">Tidak ada data pendapatan</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <h5 class="mt-2 mb-2">Rincian Pengeluaran</h5>
    <div class="table-responsive mb-4">
      <table class="report-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Keterangan</th>
            <th>Jumlah (Rp)</th>
          </tr>
        </thead>
        <tbody>
          <?php if(isset($expenseDetails) && is_array($expenseDetails) && count($expenseDetails) > 0): ?>
            <?php foreach ($expenseDetails as $row): ?>
            <tr>
              <td><?= $row['date'] ?: '-' ?></td>
              <td><?= $row['desc'] ?: '-' ?></td>
              <td>Rp <?= number_format($row['amount'],0,',','.') ?></td>
            </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="3" class="text-center">Tidak ada data pengeluaran</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <h5 class="mt-2 mb-2">Ringkasan</h5>
    <div class="table-responsive">
      <table class="report-table">
        <tbody>
          <tr>
            <th style="width:50%;">Total Pendapatan</th>
            <td>Rp <?= number_format($summary['income'],0,',','.') ?></td>
          </tr>
          <tr>
            <th>Total Pengeluaran</th>
            <td>Rp <?= number_format($summary['expense'],0,',','.') ?></td>
          </tr>
          <tr>
            <th>Selisih</th>
            <td>Rp <?= number_format($summary['income'] - $summary['expense'],0,',','.') ?></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
