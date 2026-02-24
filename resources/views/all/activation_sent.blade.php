<body class="bg-gray-200">
  <div class="container position-sticky z-index-sticky top-0">
    <div class="row">
      <div class="col-12">
      </div>
    </div>
  </div>
  <main class="main-content  mt-0">
    <div class="page-header align-items-start min-vh-100">
      <span class="mask bg-gradient-dark opacity-6"></span>
      <div class="container my-auto">
        <div class="row">
          <div class="col-lg-4 col-md-8 col-12 mx-auto">
            <div class="card z-index-0 fadeIn3 fadeInBottom">
              <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                <div class="bg-gradient-dark shadow-dark border-radius-lg py-3 pe-1">
                  <h4 class="text-white font-weight-bolder text-center mt-2 mb-0">Registrasi Berhasil</h4>
                </div>
              </div>
              <div class="card-body text-center">
                <?php if(session('success')): ?>
                  <div class="alert alert-success text-white">
                    <?= session('success') ?>
                  </div>
                <?php endif; ?>
                <p class="mt-3 mb-4">
                  Link Aktivasi telah dikirim ke anda.<br>
                  Silakan cek email dan klik link aktivasi untuk mengaktifkan akun.
                </p>
                <a href="/login" class="btn bg-gradient-dark w-100 my-2">Kembali ke Login</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</body>

