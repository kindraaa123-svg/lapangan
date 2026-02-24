<body class="bg-gray-200">
  <div class="container position-sticky z-index-sticky top-0">
    <div class="row">
      <div class="col-12">
      </div>
    </div>
  </div>
  <main class="main-content  mt-0">
     <div class="page-header align-items-start min-vh-100" style="background-image: url('https://images.unsplash.com/photo-1497294815431-9365093b7331?ixlib=rb-1.2.1&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=1950&q=80');">
      <span class="mask bg-gradient-dark opacity-6"></span>
      <div class="container my-auto">
        <div class="row">
          <div class="col-lg-4 col-md-8 col-12 mx-auto">
            <div class="card z-index-0 fadeIn3 fadeInBottom">
              <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                <div class="bg-gradient-dark shadow-dark border-radius-lg py-3 pe-1">
                  <h4 class="text-white font-weight-bolder text-center mt-2 mb-0">Verifikasi OTP</h4>
                </div>
              </div>
              <div class="card-body">
                <?php if(session('error')): ?>
                    <div class="alert alert-danger text-white">
                        <?= session('error') ?>
                    </div>
                <?php endif; ?>
                <?php if(session('success')): ?>
                    <div class="alert alert-success text-white">
                        <?= session('success') ?>
                    </div>
                <?php endif; ?>
                <form role="form" class="text-start" action="/reset-password/telepon" method="post">
                  <?= csrf_field() ?>
                  <div class="input-group input-group-outline my-3">
                    <input type="number" class="form-control" name="otp" placeholder="Kode OTP" required>
                  </div>
                  <div class="input-group input-group-outline my-3">
                    <input type="password" class="form-control" name="password" placeholder="Password baru" required>
                  </div>
                  <div class="input-group input-group-outline my-3">
                    <input type="password" class="form-control" name="password_confirmation" placeholder="Ulangi password baru" required>
                  </div>
                  <div class="text-center">
                    <button type="submit" class="btn bg-gradient-dark w-100 my-4 mb-2">Ganti password</button>
                  </div>
                  <p class="mt-4 text-sm text-center">
                    <a href="/login" class="text-primary text-gradient font-weight-bold">Kembali ke Login</a>
                  </p>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</body>

