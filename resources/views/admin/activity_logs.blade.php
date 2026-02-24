<body class="g-sidenav-show  bg-gray-100">
  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
    <div class="container-fluid py-2">
      <div class="row">
        <div class="col-12">
          <div class="card my-4">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
                <h6 class="text-white text-capitalize ps-3">Activity Logs</h6>
              </div>
            </div>
            <div class="card-body px-3 pb-2">
              <form method="GET" action="/activity-logs" class="row g-2 mb-4">
                <div class="col-12 col-md-3">
                  <label class="text-xs text-secondary mb-1">Role</label>
                  <select name="role" class="form-control form-control-sm">
                    <option value="">Semua</option>
                    <?php foreach ($roleOptions as $role) { ?>
                    <option value="<?= $role ?>" <?= ($filters['role'] ?? '') === $role ? 'selected' : '' ?>><?= $role ?></option>
                    <?php } ?>
                  </select>
                </div>
                <div class="col-12 col-md-3">
                  <label class="text-xs text-secondary mb-1">Aksi</label>
                  <select name="action" class="form-control form-control-sm">
                    <option value="">Semua</option>
                    <?php foreach ($actionOptions as $action) { ?>
                    <option value="<?= $action ?>" <?= ($filters['action'] ?? '') === $action ? 'selected' : '' ?>><?= $action ?></option>
                    <?php } ?>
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
                <div class="col-12 col-md-2 d-flex align-items-end">
                  <button type="submit" class="btn btn-sm btn-dark me-2">Filter</button>
                  <a href="/activity-logs" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
              </form>
              <div class="table-responsive p-0">
                <table class="table align-items-center mb-0">
                  <thead>
                    <tr>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Waktu</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">User</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Role</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Aksi</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Deskripsi</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">IP</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Latitude</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Longitude</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($logs as $log) { ?>
                    <tr>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $log->created_at ?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $log->user_email ?? '-' ?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $log->user_role ?? '-' ?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $log->action ?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $log->description ?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $log->ip ?? '-' ?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $log->latitude ?? '-' ?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $log->longitude ?? '-' ?></p>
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
