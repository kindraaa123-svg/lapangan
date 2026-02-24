<body class="g-sidenav-show bg-gray-100">
<main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
  <div class="container-fluid py-4">
    <?php if(session('success')): ?>
      <div class="alert alert-success" role="alert"><?= session('success') ?></div>
    <?php endif; ?>
    <?php if(session('error')): ?>
      <div class="alert alert-danger" role="alert"><?= session('error') ?></div>
    <?php endif; ?>
    <div class="row justify-content-center">
      <div class="col-md-6">
        <div class="card">
          <div class="card-header pb-0">
            <h6>Detail Pembayaran</h6>
          </div>
          <div class="card-body">
            <p class="text-sm mb-1"><strong>Lapangan:</strong> <?= htmlspecialchars($row->fieldname ?? 'Lapangan',ENT_QUOTES) ?></p>
            <p class="text-sm mb-1"><strong>Tanggal Booking:</strong> <?= htmlspecialchars($row->date,ENT_QUOTES) ?></p>
            <p class="text-sm mb-1"><strong>Jam:</strong> <?= htmlspecialchars(substr($row->time_start,0,5),ENT_QUOTES) ?> - <?= htmlspecialchars(substr($row->time_end,0,5),ENT_QUOTES) ?></p>
            <p class="text-sm mb-3"><strong>Total:</strong> Rp <?= number_format((float)$row->payment_amount,0,',','.') ?></p>
            <?php $status = $row->payment_status ?: 'unpaid'; ?>
            <p class="text-sm mb-3">
              <strong>Status:</strong>
              <?php if($status === 'paid'): ?>
                <span class="badge bg-gradient-success">Sudah dibayar</span>
              <?php else: ?>
                <span class="badge bg-gradient-warning text-dark">Belum dibayar</span>
              <?php endif; ?>
            </p>
            <?php if($status === 'paid' && $row->paid_at): ?>
              <p class="text-xs text-secondary mb-3">Dibayar pada: <?= htmlspecialchars($row->paid_at,ENT_QUOTES) ?></p>
            <?php endif; ?>
            <?php if($status !== 'paid'): ?>
            <form method="POST" action="/pembayaran/<?= $row->booking_route_id ?>/bayar" enctype="multipart/form-data" id="paymentForm">
              <?= csrf_field() ?>
              <div class="mb-3">
                <label class="form-label">Metode Pembayaran</label>
                <select name="method" id="paymentMethod" class="form-control" required>
                  <option value="transfer" selected>Transfer Bank</option>
                </select>
              </div>
              <div id="transferBlock">
                <div class="mb-3">
                  <label class="form-label">Nomor Rekening</label>
                  <div class="border rounded px-3 py-2">
                    <?= $system->systembank ?>
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label">Upload Bukti Transfer</label>
                  <input type="file" class="form-control" name="proof" id="proofInput">
                  <small class="text-xs text-secondary">Format: JPG, PNG, atau PDF. Maks 2MB.</small>
                </div>
              </div>
              <button type="submit" class="btn bg-gradient-success w-100">Konfirmasi Pembayaran</button>
            </form>
            <?php else: ?>
            <button type="button" class="btn bg-gradient-secondary w-100" disabled>Sudah dibayar</button>
            <?php endif; ?>
            <a href="/pembayaran" class="btn btn-link text-secondary w-100 mt-3">Kembali ke daftar pembayaran</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
</body>
