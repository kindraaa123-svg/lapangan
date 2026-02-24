<body class="g-sidenav-show bg-gray-100">
<main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
  <div class="container-fluid py-4">
    <?php if(session('success')): ?>
      <div class="alert alert-success" role="alert"><?= session('success') ?></div>
    <?php endif; ?>
    <?php if(session('error')): ?>
      <div class="alert alert-danger" role="alert"><?= session('error') ?></div>
    <?php endif; ?>
    <h3 class="mb-4">Riwayat Booking</h3>
    <div class="card">
      <div class="card-body px-0 pt-0 pb-2">
        <div class="table-responsive p-0">
          <table class="table align-items-center mb-0">
            <thead>
              <tr>
                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Lapangan</th>
                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Tanggal</th>
                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Jam</th>
                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Total</th>
                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Status Pembayaran</th>
              </tr>
            </thead>
            <tbody>
              <?php if(count($rows) === 0): ?>
              <tr>
                <td colspan="5" class="text-center text-xs text-secondary py-3">Belum ada riwayat booking</td>
              </tr>
              <?php else: ?>
              <?php foreach ($rows as $row): ?>
              <?php $status = $row->payment_status ?: $row->status; ?>
              <tr>
                <td class="text-sm"><?= htmlspecialchars($row->fieldname ?? 'Lapangan',ENT_QUOTES) ?></td>
                <td class="text-sm"><?= htmlspecialchars($row->date,ENT_QUOTES) ?></td>
                <td class="text-sm"><?= htmlspecialchars(substr($row->time_start,0,5),ENT_QUOTES) ?> - <?= htmlspecialchars(substr($row->time_end,0,5),ENT_QUOTES) ?></td>
                <td class="text-sm">Rp <?= number_format((float)$row->total_price,0,',','.') ?></td>
                <td class="text-sm">
                  <?php if($status === 'paid'): ?>
                    <span class="badge bg-gradient-success">Sudah dibayar</span>
                  <?php else: ?>
                    <span class="badge bg-gradient-warning text-dark">Belum dibayar</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>
</body>

