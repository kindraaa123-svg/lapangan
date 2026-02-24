<body class="g-sidenav-show  bg-gray-100">

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">

    <div class="container-fluid py-2">
      <div class="row">
        <div class="col-12">
          <div class="card my-4">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3 d-flex justify-content-between align-items-center">
                <h6 class="text-white text-capitalize ps-3 mb-0">Data User</h6>
                <div class="pe-3">
                  <form method="GET" action="/datauser/export" class="d-inline">
                    <button type="submit" class="btn btn-outline-light btn-sm">Export</button>
                  </form>
                  <button type="button" class="btn btn-outline-light btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportUser">Import</button>
                </div>
              </div>
            </div>
            <div class="card-body px-0 pb-2">
              <div class="table-responsive p-0">
                <table class="table align-items-center mb-0">
                  <thead>
                    <tr>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Nama</th>
                      <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Email</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">No.Telp</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Level</th>
                      <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Role</th>
                      <th class="text-secondary opacity-7" colspan="2" style="text-align: center;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                  	<?php foreach ($data as $key) { ?>
                    <tr>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $key->name ?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $key->email?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $key->phonenumber?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $key->levelname?></p>
                      </td>
                      <td>
                        <p class="text-xs font-weight-bold mb-0"><?= $key->rolename?></p>
                      </td>
                      <td class="align-middle">
                        <form method="POST" action="/datauser/<?= $key->userid ?>/reset" onsubmit="return confirm('Reset password user ini ke 12345?');">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-link text-secondary font-weight-bold text-xs p-0 m-0">Reset password</button>
                        </form>
                      </td>
                      <td class="align-middle">
                        <form method="POST" action="/datauser/<?= $key->userid ?>/delete" onsubmit="return confirm('Yakin ingin menghapus user ini?');">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-link text-secondary font-weight-bold text-xs p-0 m-0">Hapus</button>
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

      <div class="modal fade" id="modalImportUser" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h6 class="modal-title">Import Data User</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="/datauser/import" method="POST" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <div class="modal-body">
                <div class="mb-3">
                  <label class="form-label">File CSV</label>
                  <input type="file" name="user_file" class="form-control" style="border:1px solid;" required>
                  <div class="form-text">Gunakan file .csv hasil export data user.</div>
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

    </div>

  </main>
</body>
