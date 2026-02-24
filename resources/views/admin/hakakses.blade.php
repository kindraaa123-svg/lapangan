<body class="g-sidenav-show  bg-gray-100">
  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
    <div class="container-fluid py-2">
      <div class="row">
        <div class="col-12">
          <div class="card my-4">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
                <h6 class="text-white text-capitalize ps-3">Hak Akses Menu</h6>
              </div>
            </div>
            <div class="card-body px-0 pb-2">
              <div class="table-responsive p-0">
                <form method="POST" action="/hakakses">
                  <?= csrf_field() ?>
                  <table class="table align-items-center mb-0">
                    <thead>
                      <tr>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Role</th>
                        <?php foreach ($menuKeys as $key => $label) { ?>
                        <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7"><?= $label ?></th>
                        <?php } ?>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($roles as $role) { ?>
                      <tr>
                        <td>
                          <p class="text-xs font-weight-bold mb-0"><?= $role->rolename ?? ('Role '.$role->roleid) ?></p>
                        </td>
                        <?php foreach ($menuKeys as $key => $label) { 
                          $checked = isset($access[$role->roleid][$key]) ? $access[$role->roleid][$key] : false;
                        ?>
                        <td class="text-center">
                          <input type="checkbox" name="access[<?= $role->roleid ?>][<?= $key ?>]" value="1" <?= $checked ? 'checked' : '' ?>>
                        </td>
                        <?php } ?>
                      </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                  <div class="p-3">
                    <button type="submit" class="btn btn-dark">Simpan Hak Akses</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</body>

