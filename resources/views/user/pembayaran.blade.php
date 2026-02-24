<body class="g-sidenav-show bg-gray-100">
<main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
  <div class="container-fluid py-4">
    <?php if(session('success')): ?>
      <div class="alert alert-success" role="alert"><?= session('success') ?></div>
    <?php endif; ?>
    <?php if(session('error')): ?>
      <div class="alert alert-danger" role="alert"><?= session('error') ?></div>
    <?php endif; ?>
    <h3 class="mb-4">Pembayaran</h3>
    <div class="row">
      <div class="col-md-12">
        <div class="card mb-4">
          <div class="card-header pb-0">
            <h6>Transaksi Belum Dibayar</h6>
          </div>
          <div class="card-body px-0 pt-0 pb-2">
            <div class="table-responsive p-0">
              <table class="table align-items-center mb-0">
                <thead>
                  <tr>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Lapangan</th>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Tanggal</th>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Jam</th>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Total</th>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if(count($unpaid) === 0): ?>
                  <tr>
                    <td colspan="5" class="text-center text-xs text-secondary py-3">Tidak ada transaksi yang perlu dibayar</td>
                  </tr>
                  <?php else: ?>
                  <?php foreach ($unpaid as $row): ?>
                  <tr>
                    <td class="text-sm"><?= htmlspecialchars($row->fieldname ?? 'Lapangan',ENT_QUOTES) ?></td>
                    <td class="text-sm"><?= htmlspecialchars($row->booking_date ?? $row->date ?? '',ENT_QUOTES) ?></td>
                    <td class="text-sm"><?= htmlspecialchars(substr($row->time_start,0,5),ENT_QUOTES) ?> - <?= htmlspecialchars(substr($row->time_end,0,5),ENT_QUOTES) ?></td>
                    <td class="text-sm">Rp <?= number_format((float)$row->payment_amount,0,',','.') ?></td>
                    <td>
                      <a href="/pembayaran/<?= $row->booking_route_id ?>" class="btn btn-sm bg-gradient-success mb-1">Bayar</a>
                      <form method="POST" action="/pembayaran/<?= $row->booking_route_id ?>/cancel" style="display:inline;">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm bg-gradient-danger" onclick="return confirm('Yakin ingin membatalkan booking ini?');">Batalkan</button>
                      </form>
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
      <div class="col-md-12">
        <div class="card">
          <div class="card-header pb-0">
            <h6>Transaksi Sudah Dibayar</h6>
          </div>
          <div class="card-body px-0 pt-0 pb-2">
            <div class="table-responsive p-0">
              <table class="table align-items-center mb-0">
                <thead>
                  <tr>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Lapangan</th>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Tanggal</th>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Jam</th>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Total</th>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if(count($paid) === 0): ?>
                  <tr>
                    <td colspan="5" class="text-center text-xs text-secondary py-3">Belum ada transaksi yang selesai</td>
                  </tr>
                  <?php else: ?>
                  <?php foreach ($paid as $row): ?>
                  <tr>
                    <td class="text-sm"><?= htmlspecialchars($row->fieldname ?? 'Lapangan',ENT_QUOTES) ?></td>
                    <td class="text-sm"><?= htmlspecialchars($row->booking_date ?? $row->date ?? '',ENT_QUOTES) ?></td>
                    <td class="text-sm"><?= htmlspecialchars(substr($row->time_start,0,5),ENT_QUOTES) ?> - <?= htmlspecialchars(substr($row->time_end,0,5),ENT_QUOTES) ?></td>
                    <td class="text-sm">Rp <?= number_format((float)$row->payment_amount,0,',','.') ?></td>
                    <td class="text-sm"><span class="badge bg-gradient-success">Sudah dibayar</span></td>
                  </tr>
                  <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
</body>
