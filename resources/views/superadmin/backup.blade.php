<body class="g-sidenav-show  bg-gray-100">
  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
    <div class="container-fluid py-2">
      <div class="row">
        <div class="col-12">
          <div class="card my-4">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3 d-flex justify-content-between align-items-center px-3">
                <h6 class="text-white text-capitalize m-0">Database Backup</h6>
              </div>
            </div>
            <div class="card-body px-4 pb-4">
              <div class="row">
                <div class="col-12 mb-4">
                  <h6 class="text-sm text-dark mb-3">Upload Backup File</h6>
                  <div class="border border-1 border-secondary border-opacity-25 rounded-3 p-3">
                    <form method="POST" action="/restore-data" enctype="multipart/form-data" class="row g-2 align-items-center">
                      <?= csrf_field() ?>
                      <div class="col-12 col-md-8">
                        <input type="file" name="backup_file" class="form-control" required style="border:1px solid;">
                      </div>
                      <div class="col-12 col-md-4 text-md-end">
                        <button type="submit" class="btn btn-dark">Upload dan Restore</button>
                      </div>
                    </form>
                    <p class="text-xs text-secondary mt-2 mb-0">Upload file backup .json yang sebelumnya diunduh. Proses restore akan mengganti isi database sesuai file.</p>
                  </div>
                </div>
                <div class="col-12">
                  <h6 class="text-sm text-dark mb-3">Backup Sekarang</h6>
                  <div class="border border-1 border-secondary border-opacity-25 rounded-3 p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="text-sm text-secondary">Klik tombol di bawah ini untuk mengunduh backup database saat ini.</div>
                    <form method="POST" action="/backup-data/download" class="m-0">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-dark">Download Backup</button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</body>
