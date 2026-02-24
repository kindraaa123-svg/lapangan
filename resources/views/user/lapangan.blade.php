<body class="g-sidenav-show bg-gray-100">
<main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
<div class="container-fluid py-4">
  <?php if(session('success')): ?>
    <div class="alert alert-success" role="alert"><?= session('success') ?></div>
  <?php endif; ?>
  <?php if(session('error')): ?>
    <div class="alert alert-danger" role="alert"><?= session('error') ?></div>
  <?php endif; ?>
  <?php
    $canBooking = isset($canBooking) ? $canBooking : false;
    $canManageField = isset($canManageField) ? $canManageField : false;
  ?>
  <div class="align-items-center">
    <h3 class="mb-0">Lapangan</h3>
      <?php if ($canManageField): ?>
      <div class="d-flex gap-2" style="margin-top:20px;">
        <form method="GET" action="/lapangan/export" class="m-0">
          <button type="submit" class="btn btn-outline-dark btn-sm">Export</button>
        </form>
        <button class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportLapangan">Import</button>
        <button class="btn bg-gradient-success" data-bs-toggle="modal" data-bs-target="#modalAdd" id="btnTambahData">Tambah Data</button>
      </div>
      <?php endif; ?>
      <div class="input-group input-group-outline" style="margin-top:15px; width: 700px; ">
        <input type="text" class="form-control" id="lapanganSearch" placeholder="Cari lapangan">
      </div>
  </div>
  <div class="row" id="lapanganList">
    @foreach ($data as $key)
    <div class="col-md-4 lapangan-item">
      <div class="card mt-4">
        <div class="card-header p-0">
          <?php $img = $key->picture ? asset('storage/'.$key->picture) : asset('assets/img/team-2.jpg'); ?>
          <img src="<?= $img ?>" class="w-100" style="height:200px;object-fit:cover;">
        </div>
        <div class="card-body">
          <h6 class="mb-1"><?= $key->fieldname ?></h6>
          <p class="text-xs text-secondary mb-2"><?= $key->categoryname ?> • <?= $key->size ?><?php if(isset($key->location) && $key->location): ?> • <?= htmlspecialchars($key->location,ENT_QUOTES) ?><?php endif; ?></p>
          <?php
            $displayPrice = null;
            if (isset($key->today_price) && $key->today_price !== null) {
              $displayPrice = $key->today_price;
            } elseif (isset($key->schedule_min_price) && $key->schedule_min_price !== null) {
              $displayPrice = $key->schedule_min_price;
            } else {
              $displayPrice = isset($key->priceperhour) ? $key->priceperhour : 0;
            }
          ?>
          <p class="mb-0 text-sm">Rp <?= number_format((float)$displayPrice,0,',','.') ?>/jam</p>
          <?php
            $openDisp = isset($key->today_open) && $key->today_open ? $key->today_open : (isset($key->schedule_open) ? $key->schedule_open : null);
            $closeDisp = isset($key->today_close) && $key->today_close ? $key->today_close : (isset($key->schedule_close) ? $key->schedule_close : null);
          ?>
          <?php if($openDisp && $closeDisp): ?>
            <p class="text-xs text-secondary mb-0">Jam buka: <?= $openDisp ?> - <?= $closeDisp ?></p>
          <?php endif; ?>
          <p class="text-xs text-secondary mt-1">Tersedia: <?= $key->stock ?></p>
          <?php if(isset($key->schedule_lines) && is_array($key->schedule_lines) && count($key->schedule_lines) > 0): ?>
            <div class="mt-2">
              <?php foreach ($key->schedule_lines as $ln): 
                $op = isset($ln['open']) && $ln['open'] ? str_replace(':','.', substr($ln['open'],0,5)) : '-';
                $cl = isset($ln['close']) && $ln['close'] ? str_replace(':','.', substr($ln['close'],0,5)) : '-';
                $prRaw = isset($ln['price']) ? $ln['price'] : (isset($key->priceperhour) ? $key->priceperhour : 0);
                $pr = number_format((float)$prRaw,0,',','.');
                $cls = (isset($ln['is_today']) && $ln['is_today']) ? 'text-success' : '';
              ?>
                <div class="text-xs <?= $cls ?>"><?= $ln['label'] ?> <?= $op ?>-<?= $cl ?> <?= $pr ?></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="card-footer d-flex gap-2">
          <?php if ($canBooking): ?>
          <button class="btn btn-sm bg-gradient-success flex-fill btn-booking"
            data-bs-toggle="modal" data-bs-target="#modalBooking"
            data-id="<?= $key->fieldid ?? '' ?>"
            data-name="<?= htmlspecialchars($key->fieldname,ENT_QUOTES) ?>"
            data-price="<?= (float)$displayPrice ?>"
            data-open="<?= $openDisp ?: '' ?>"
            data-close="<?= $closeDisp ?: '' ?>"
          >Booking</button>
          <?php endif; ?>
          <?php if ($canManageField): ?>
          <button class="btn btn-sm bg-gradient-info flex-fill btn-detail"
            data-bs-toggle="modal" data-bs-target="#modalDetail"
            data-id="<?= $key->fieldid ?? '' ?>"
            data-name="<?= htmlspecialchars($key->fieldname,ENT_QUOTES) ?>"
            data-desc="<?= htmlspecialchars($key->description,ENT_QUOTES) ?>"
            data-fieldprice="<?= isset($key->priceperhour) ? $key->priceperhour : '' ?>"
            data-size="<?= htmlspecialchars($key->size,ENT_QUOTES) ?>"
            data-location="<?= isset($key->location) ? htmlspecialchars($key->location,ENT_QUOTES) : '' ?>"
            data-categoryid="<?= $key->categoryid ?? '' ?>"
            data-categoryname="<?= htmlspecialchars($key->categoryname,ENT_QUOTES) ?>"
            data-stock="<?= $key->stock ?>"
            data-scheduleprice="<?= isset($key->today_price) ? $key->today_price : (isset($key->schedule_min_price) ? $key->schedule_min_price : '') ?>"
            data-open="<?= isset($key->today_open) && $key->today_open ? $key->today_open : (isset($key->schedule_open) ? $key->schedule_open : '') ?>"
            data-close="<?= isset($key->today_close) && $key->today_close ? $key->today_close : (isset($key->schedule_close) ? $key->schedule_close : '') ?>"
            <?php
              $byIdx = [];
              if (isset($key->schedule_lines) && is_array($key->schedule_lines)) {
                foreach ($key->schedule_lines as $ln) { $byIdx[$ln['idx']] = $ln; }
              }
              for ($di=0; $di<7; $di++) {
                $op = isset($byIdx[$di]['open']) ? $byIdx[$di]['open'] : '';
                $cl = isset($byIdx[$di]['close']) ? $byIdx[$di]['close'] : '';
                $pr = isset($byIdx[$di]['price']) ? $byIdx[$di]['price'] : '';
                echo ' data-open'.$di.'="'.htmlspecialchars($op,ENT_QUOTES).'"';
                echo ' data-close'.$di.'="'.htmlspecialchars($cl,ENT_QUOTES).'"';
                echo ' data-price'.$di.'="'.htmlspecialchars((string)$pr,ENT_QUOTES).'"';
              }
            ?>
            data-picture="<?= $img ?>"
          >Detail</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    @endforeach
  </div>
</div>

<div class="modal fade" id="modalImportLapangan" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title">Import Data Lapangan</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="/lapangan/import" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">File CSV</label>
            <input type="file" name="lapangan_file" class="form-control" style="border: 1px solid;" required>
            <div class="form-text">Gunakan file .csv hasil export data lapangan.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-link text-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn bg-gradient-success">Import</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="modalAdd" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title">Tambah Data Lapangan</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="addForm" action="/lapangan/create" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal-body">
          <div class="row">
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Nama Lapangan</label>
                <input type="text" class="form-control" name="fieldname" style="border: 1px solid;" required>
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Kategori</label>
                <select class="form-select" name="categoryid" style="border: 1px solid;" required>
                  <option value="" disabled selected>Pilih kategori</option>
                  @foreach ($categories as $c)
                  <option value="<?= $c->categoryid ?>"><?= $c->categoryname ?></option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="col-md-12">
              <div class="mb-3">
                <label class="form-label">Deskripsi</label>
                <textarea class="form-control" rows="3" style="border: 1px solid;" name="description"></textarea>
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Ukuran</label>
                <input type="text" class="form-control" style="border: 1px solid;" name="size">
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Lokasi</label>
                <input type="text" class="form-control" style="border: 1px solid;" name="location">
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Stok Tersedia</label>
                <input type="number" class="form-control" style="border: 1px solid;" name="stock" min="0" required>
              </div>
            </div>
            <div class="col-md-12">
              <div class="mb-3">
                <label class="form-label">Gambar</label>
                <input type="file" class="form-control" style="border: 1px solid;" name="picture" accept="image/*">
              </div>
            </div>
            <div class="col-md-12">
              <hr>
              <label class="form-label">Jadwal (opsional)</label>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Jam Buka</label>
                <input type="time" class="form-control" style="border: 1px solid;" name="schedule_open">
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Jam Tutup</label>
                <input type="time" class="form-control" style="border: 1px solid;" name="schedule_close">
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Harga/Jam (Jadwal)</label>
                <input type="number" class="form-control" style="border: 1px solid;" name="schedule_price" min="0" step="1000">
              </div>
            </div>
            <div class="col-md-12 d-flex align-items-center justify-content-between">
              <label class="form-label">Jadwal Mingguan (opsional)</label>
              <button type="button" class="btn btn-sm btn-outline-secondary" id="addWeeklyToggle">Atur Jadwal Mingguan</button>
            </div>
            <div class="col-md-12" id="addWeeklyBlock" style="display:none;">
            <?php $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu']; ?>
            <?php for($di=0;$di<7;$di++): ?>
            <div class="col-md-12">
              <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3"><div class="text-xs text-secondary"><?= $days[$di] ?></div></div>
                <div class="col-4 col-md-3">
                  <label class="form-label mb-1">Buka</label>
                  <input type="time" class="form-control" style="border: 1px solid;" name="schedule_open_<?= $di ?>">
                </div>
                <div class="col-4 col-md-3">
                  <label class="form-label mb-1">Tutup</label>
                  <input type="time" class="form-control" style="border: 1px solid;" name="schedule_close_<?= $di ?>">
                </div>
                <div class="col-4 col-md-3">
                  <label class="form-label mb-1">Harga</label>
                  <input type="number" class="form-control" style="border: 1px solid;" name="schedule_price_<?= $di ?>" min="0" step="1000">
                </div>
              </div>
            </div>
            <?php endfor; ?>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-link text-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn bg-gradient-success">Simpan</button>
        </div>
      </form>
    </div>
  </div>
 </div>

<div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title">Detail Lapangan</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="detailForm" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal-body">
          <div class="row">
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Nama Lapangan</label>
                <input type="text" class="form-control" name="fieldname" style="border: 1px solid;" required>
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Kategori</label>
                <select class="form-select" name="categoryid" required>
                  <option value="" disabled>Pilih kategori</option>
                  @foreach ($categories as $c)
                  <option value="<?= $c->categoryid ?>"><?= $c->categoryname ?></option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="col-md-12">
              <div class="mb-3">
                <label class="form-label">Deskripsi</label>
                <textarea class="form-control" rows="3" style="border: 1px solid;" name="description"></textarea>
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Ukuran</label>
                <input type="text" class="form-control" style="border: 1px solid;" name="size">
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Lokasi</label>
                <input type="text" class="form-control" style="border: 1px solid;" name="location">
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Stok Tersedia</label>
                <input type="number" class="form-control" style="border: 1px solid;" name="stock" min="0" required>
              </div>
            </div>
            <div class="col-md-12">
              <div class="mb-3">
                <label class="form-label">Gambar</label>
                <input type="file" class="form-control" style="border: 1px solid;" name="picture" accept="image/*">
              </div>
            </div>
            <div class="col-md-12">
              <hr>
              <label class="form-label">Jadwal</label>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Jam Buka</label>
                <input type="time" class="form-control" style="border: 1px solid;" name="schedule_open">
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Jam Tutup</label>
                <input type="time" class="form-control" style="border: 1px solid;" name="schedule_close">
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">Harga/Jam (Jadwal)</label>
                <input type="number" class="form-control" style="border: 1px solid;" name="schedule_price" min="0" step="1000">
              </div>
            </div>
            <div class="col-md-12 d-flex align-items-center justify-content-between">
              <label class="form-label">Jadwal Mingguan</label>
              <button type="button" class="btn btn-sm btn-outline-secondary" id="detailWeeklyToggle">Atur Jadwal Mingguan</button>
            </div>
            <div class="col-md-12" id="detailWeeklyBlock" style="display:none;">
            <?php $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu']; ?>
            <?php for($di=0;$di<7;$di++): ?>
            <div class="col-md-12">
              <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3"><div class="text-xs text-secondary"><?= $days[$di] ?></div></div>
                <div class="col-4 col-md-3">
                  <label class="form-label mb-1">Buka</label>
                  <input type="time" class="form-control" style="border: 1px solid;" name="schedule_open_<?= $di ?>">
                </div>
                <div class="col-4 col-md-3">
                  <label class="form-label mb-1">Tutup</label>
                  <input type="time" class="form-control" style="border: 1px solid;" name="schedule_close_<?= $di ?>">
                </div>
                <div class="col-4 col-md-3">
                  <label class="form-label mb-1">Harga</label>
                  <input type="number" class="form-control" style="border: 1px solid;" name="schedule_price_<?= $di ?>" min="0" step="1000">
                </div>
              </div>
            </div>
            <?php endfor; ?>
            </div>
          </div>
        </div>
      </form>
      <div class="modal-footer d-flex justify-content-between">
        <form id="detailDeleteForm" method="POST">
          <?= csrf_field() ?>
          <button type="submit" class="btn bg-gradient-danger" id="detailDeleteBtn">Hapus</button>
        </form>
        <div>
          <button type="button" class="btn btn-link text-secondary" data-bs-dismiss="modal">Tutup</button>
          <button type="submit" class="btn bg-gradient-success" form="detailForm">Simpan</button>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modalBooking" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title">Booking Lapangan</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="bookingForm" method="POST">
        <?= csrf_field() ?>
        <div class="modal-body">
          <input type="hidden" name="field_id" id="bookingFieldId">
          <div class="mb-3">
            <label class="form-label">Lapangan</label>
            <input type="text" class="form-control" id="bookingFieldName" disabled>
          </div>
          <div class="mb-3">
            <label class="form-label">Harga/Jam</label>
            <input type="text" class="form-control" id="bookingPrice" disabled>
          </div>
          <div class="row">
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Tanggal Booking</label>
                <input type="date" class="form-control" name="booking_date" required min="<?= date('Y-m-d') ?>">
              </div>
            </div>
            <div class="col-md-3">
              <div class="mb-3">
                <label class="form-label">Jam Mulai</label>
                <input type="time" class="form-control" name="time_start" required>
              </div>
            </div>
            <div class="col-md-3">
              <div class="mb-3">
                <label class="form-label">Jam Selesai</label>
                <input type="time" class="form-control" name="time_end" required>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-link text-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn bg-gradient-success">Lanjut ke Pembayaran</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var addModal = document.getElementById('modalAdd');
  var addForm = document.getElementById('addForm');
  var detailModal = document.getElementById('modalDetail');
  var detailForm = document.getElementById('detailForm');
  var detailDeleteForm = document.getElementById('detailDeleteForm');
  var detailDeleteBtn = document.getElementById('detailDeleteBtn');
  var btnTambah = document.getElementById('btnTambahData');
  var addWeeklyToggle = document.getElementById('addWeeklyToggle');
  var addWeeklyBlock = document.getElementById('addWeeklyBlock');
  var detailWeeklyToggle = document.getElementById('detailWeeklyToggle');
  var detailWeeklyBlock = document.getElementById('detailWeeklyBlock');
  var currentId = null;
  var bookingForm = document.getElementById('bookingForm');
  var bookingFieldId = document.getElementById('bookingFieldId');
  var bookingFieldName = document.getElementById('bookingFieldName');
  var bookingPrice = document.getElementById('bookingPrice');
  var searchInput = document.getElementById('lapanganSearch');
  var lapanganItems = document.querySelectorAll('#lapanganList .lapangan-item');

  if (btnTambah && addForm) {
    btnTambah.addEventListener('click', function() {
      currentId = null;
      addForm.reset();
      addForm.setAttribute('action','/lapangan/create');
      if (addWeeklyBlock) addWeeklyBlock.style.display = 'none';
      if (addWeeklyToggle) addWeeklyToggle.textContent = 'Atur Jadwal Mingguan';
    });
  }

  if (addWeeklyToggle && addWeeklyBlock) {
    addWeeklyToggle.addEventListener('click', function() {
      var visible = addWeeklyBlock.style.display !== 'none';
      addWeeklyBlock.style.display = visible ? 'none' : 'block';
      addWeeklyToggle.textContent = visible ? 'Atur Jadwal Mingguan' : 'Sembunyikan Jadwal Mingguan';
    });
  }

  document.querySelectorAll('.btn-detail').forEach(function(btn) {
    btn.addEventListener('click', function() {
      currentId = this.dataset.id || '';
      detailForm.reset();
      detailForm.setAttribute('action','/lapangan/' + currentId + '/update');
      detailForm.querySelector('[name="fieldname"]').value = this.dataset.name || '';
      detailForm.querySelector('[name="description"]').value = this.dataset.desc || '';
      if (detailForm.querySelector('[name="priceperhour"]')) {
        detailForm.querySelector('[name="priceperhour"]').value = this.dataset.fieldprice || '';
      }
      detailForm.querySelector('[name="size"]').value = this.dataset.size || '';
      detailForm.querySelector('[name="location"]').value = this.dataset.location || '';
      detailForm.querySelector('[name="stock"]').value = this.dataset.stock || '';
      if (detailForm.querySelector('[name="schedule_open"]')) {
        detailForm.querySelector('[name="schedule_open"]').value = this.dataset.open || '';
      }
      if (detailForm.querySelector('[name="schedule_close"]')) {
        detailForm.querySelector('[name="schedule_close"]').value = this.dataset.close || '';
      }
      if (detailForm.querySelector('[name="schedule_price"]')) {
        detailForm.querySelector('[name="schedule_price"]').value = this.dataset.scheduleprice || '';
      }
      for (var di=0; di<7; di++) {
        var op = this.dataset['open'+di] || '';
        var cl = this.dataset['close'+di] || '';
        var pr = this.dataset['price'+di] || '';
        var opEl = detailForm.querySelector('[name="schedule_open_'+di+'"]');
        var clEl = detailForm.querySelector('[name="schedule_close_'+di+'"]');
        var prEl = detailForm.querySelector('[name="schedule_price_'+di+'"]');
        if (opEl) opEl.value = op;
        if (clEl) clEl.value = cl;
        if (prEl) prEl.value = pr;
      }
      var hasWeekly = false;
      for (var di=0; di<7; di++) {
        if ((this.dataset['open'+di] && this.dataset['open'+di].trim() !== '') ||
            (this.dataset['close'+di] && this.dataset['close'+di].trim() !== '') ||
            (this.dataset['price'+di] && this.dataset['price'+di].trim() !== '')) {
          hasWeekly = true; break;
        }
      }
      if (detailWeeklyBlock && detailWeeklyToggle) {
        if (hasWeekly) {
          detailWeeklyBlock.style.display = 'block';
          detailWeeklyToggle.textContent = 'Sembunyikan Jadwal Mingguan';
        } else {
          detailWeeklyBlock.style.display = 'none';
          detailWeeklyToggle.textContent = 'Atur Jadwal Mingguan';
        }
      }
      var sel = detailForm.querySelector('[name="categoryid"]');
      if (sel) {
        sel.value = this.dataset.categoryid || '';
      }
      detailDeleteForm.setAttribute('action','/lapangan/' + currentId + '/delete');
    });
  });

  if (detailWeeklyToggle && detailWeeklyBlock) {
    detailWeeklyToggle.addEventListener('click', function() {
      var visible = detailWeeklyBlock.style.display !== 'none';
      detailWeeklyBlock.style.display = visible ? 'none' : 'block';
      detailWeeklyToggle.textContent = visible ? 'Atur Jadwal Mingguan' : 'Sembunyikan Jadwal Mingguan';
    });
  }
  if (detailDeleteBtn) {
    detailDeleteBtn.addEventListener('click', function(e) {
      if (!confirm('Yakin ingin menghapus data ini?')) {
        e.preventDefault();
      }
    });
  }

  document.querySelectorAll('.btn-booking').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var fid = this.dataset.id || '';
      var fname = this.dataset.name || '';
      var price = this.dataset.price || '0';
      var openTime = this.dataset.open || '';
      var closeTime = this.dataset.close || '';
      if (bookingForm) {
        bookingForm.setAttribute('action','/lapangan/' + fid + '/booking');
      }
      if (bookingFieldId) bookingFieldId.value = fid;
      if (bookingFieldName) bookingFieldName.value = fname;
      if (bookingPrice) bookingPrice.value = 'Rp ' + (parseInt(price,10) || 0).toLocaleString('id-ID') + '/jam';
      var dateInput = bookingForm ? bookingForm.querySelector('[name="booking_date"]') : null;
      var startInput = bookingForm ? bookingForm.querySelector('[name="time_start"]') : null;
      var endInput = bookingForm ? bookingForm.querySelector('[name="time_end"]') : null;
      if (dateInput) {
        var today = new Date();
        var m = (today.getMonth()+1).toString().padStart(2,'0');
        var d = today.getDate().toString().padStart(2,'0');
        var todayStr = today.getFullYear() + '-' + m + '-' + d;
        if (!dateInput.value || dateInput.value < todayStr) {
          dateInput.value = todayStr;
        }
        dateInput.min = todayStr;
      }
    if (startInput) {
      if (openTime) {
        if (!startInput.value) {
          startInput.value = openTime;
        }
      }
      startInput.removeAttribute('min');
    }
    if (endInput) {
      if (closeTime) {
        if (!endInput.value) {
          endInput.value = closeTime;
        }
      }
      endInput.removeAttribute('max');
    }
    });
  });
  if (searchInput && lapanganItems.length) {
    searchInput.addEventListener('input', function() {
      var q = (this.value || '').toLowerCase();
      lapanganItems.forEach(function(item) {
        var text = item.textContent || '';
        item.style.display = !q || text.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }
});
</script>
</main>
</body>
