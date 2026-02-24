<body class="g-sidenav-show  bg-gray-100">
  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
    <div class="container-fluid py-2">
      <div class="row">
        <div class="col-12">
          <div class="card my-4">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
                <h6 class="text-white text-capitalize ps-3">Restore Data (Recycle Bin)</h6>
              </div>
            </div>
            <div class="card-body px-4 pb-4">
              <form method="GET" action="/restore-data" class="row g-2 mb-4">
                <div class="col-12 col-md-3">
                  <label class="text-xs text-secondary mb-1">Jenis Data</label>
                  <select name="type" class="form-control form-control-sm">
                    <option value="field" <?= ($filters['type'] ?? 'field') === 'field' ? 'selected' : '' ?>>Lapangan</option>
                    <option value="user" <?= ($filters['type'] ?? 'field') === 'user' ? 'selected' : '' ?>>User</option>
                  </select>
                </div>
                <div class="col-6 col-md-2">
                  <label class="text-xs text-secondary mb-1">Aksi</label>
                  <select name="action" class="form-control form-control-sm">
                    <?php $act = $filters['action'] ?? ''; ?>
                    <option value="" <?= $act === '' ? 'selected' : '' ?>>Semua</option>
                    <option value="delete" <?= $act === 'delete' ? 'selected' : '' ?>>Delete</option>
                    <option value="edit" <?= $act === 'edit' ? 'selected' : '' ?>>Edit</option>
                  </select>
                </div>
                <div class="col-6 col-md-2">
                  <label class="text-xs text-secondary mb-1">Tanggal Dari</label>
                  <input type="date" name="date_from" class="form-control form-control-sm" value="<?= $filters['date_from'] ?? '' ?>">
                </div>
                <div class="col-6 col-md-2">
                  <label class="text-xs text-secondary mb-1">Tanggal Sampai</label>
                  <input type="date" name="date_to" class="form-control form-control-sm" value="<?= $filters['date_to'] ?? '' ?>">
                </div>
                <div class="col-12 col-md-3 d-flex align-items-end">
                  <button type="submit" class="btn btn-sm btn-dark me-2 w-100">Terapkan</button>
                </div>
              </form>
              <div class="table-responsive">
                <table class="table align-items-center mb-0">
                  <thead>
                    <tr>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Waktu Hapus</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Jenis</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">ID Asli</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Ringkasan</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Dihapus Oleh</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">IP Address</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($items as $row) { ?>
                    <tr>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $row->deleted_at ?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0">
                          <?php
                            $label = $row->type === 'user' ? 'User' : 'Lapangan';
                            if (isset($row->action) && $row->action) {
                              $act = strtolower($row->action);
                              if ($act === 'delete') $label .= ' (Delete)';
                              elseif ($act === 'edit') $label .= ' (Edit)';
                            }
                          ?>
                          <?= $label ?>
                        </p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $row->original_id ?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $row->summary ?? '-' ?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0">
                          <?php
                            $name = $row->deleter_email ?? null;
                            if (!$name && isset($row->deleter_userid)) {
                              $name = 'User ID '.$row->deleter_userid;
                            }
                            if (!$name && isset($row->deleted_by)) {
                              $name = 'User ID '.$row->deleted_by;
                            }
                          ?>
                          <?= $name ?: '-' ?>
                        </p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $row->deleted_ip ?? '-' ?></p>
                      </td>
                      <td class="text-sm">
                        <form method="POST" action="/restore-data/<?= $row->id ?>/restore" style="display:inline-block">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-success mb-0" onclick="return confirm('Restore data ini?');">Restore</button>
                        </form>
                        <form method="POST" action="/restore-data/<?= $row->id ?>/delete" style="display:inline-block">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-danger mb-0" onclick="return confirm('Hapus permanen data ini?');">Hapus Permanen</button>
                        </form>
                      </td>
                    </tr>
                    <?php } ?>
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
