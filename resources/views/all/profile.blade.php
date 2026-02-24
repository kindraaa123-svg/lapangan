<body class="g-sidenav-show  bg-gray-100">

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
    <div class="container-fluid py-4">
      <?php if(session('success')): ?>
      <div class="alert alert-success" role="alert">
        <?= session('success') ?>
      </div>
      <?php endif; ?>
      <?php if(session('error')): ?>
      <div class="alert alert-danger" role="alert">
        <?= session('error') ?>
      </div>
      <?php endif; ?>

      <div class="row">
        <div class="col-12 col-lg-6">
          <div class="card my-4">
            <div class="card-header p-3 pb-0">
              <div class="d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Profil Akun</h6>
              </div>
            </div>
            <div class="card-body p-3">
              <form method="POST" action="/profil/update">
                <?= csrf_field() ?>
                <div class="mb-3">
                  <label class="form-label">Nama</label>
                  <div class="input-group input-group-outline">
                    <input type="text" name="name" class="form-control" value="<?= old('name', $user->name ?? '') ?>" required>
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label">Email</label>
                  <div class="input-group input-group-outline">
                    <input type="email" name="email" class="form-control" value="<?= old('email', $user->email ?? '') ?>" required>
                  </div>
                  <small class="text-xs text-secondary">Jika Anda mengubah email, link konfirmasi akan dikirim ke email baru.</small>
                </div>
                <div class="mb-3">
                  <label class="form-label">Nomor Telepon</label>
                  <div class="input-group input-group-outline">
                    <input type="text" name="phonenumber" class="form-control" value="<?= old('phonenumber', $user->phonenumber ?? '') ?>">
                  </div>
                </div>
                <div class="text-end">
                  <button type="submit" class="btn bg-gradient-dark">Simpan Perubahan Profil</button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <div class="col-12 col-lg-6">
          <div class="card my-4">
            <div class="card-header p-3 pb-0">
              <h6 class="mb-0">Ganti Password</h6>
            </div>
            <div class="card-body p-3">
              <form method="POST" action="/profil/password">
                <?= csrf_field() ?>
                <div class="mb-3">
                  <label class="form-label">Password Lama</label>
                  <div class="input-group input-group-outline">
                    <input type="password" name="old_password" class="form-control" required>
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label">Password Baru</label>
                  <div class="input-group input-group-outline">
                    <input type="password" name="new_password" class="form-control" required>
                  </div>
                  <small class="text-xs text-secondary">Minimal 6 karakter.</small>
                </div>
                <div class="text-end">
                  <button type="submit" class="btn bg-gradient-dark">Ubah Password</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>

    </div>
  </main>
</body>

