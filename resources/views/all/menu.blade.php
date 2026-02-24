  <?php
  $userid = session('userid');
  $roleid = session('roleid');
  $levelid = session('levelid');
  $allowedMenus = [];

  if (!$userid) {
      $allowedMenus = ['dashboard','lapangan','login'];
  } else {
      if (\Illuminate\Support\Facades\Schema::hasTable('menu_access')) {
          $targetRoleId = $roleid;
          if (!$targetRoleId && $levelid && \Illuminate\Support\Facades\Schema::hasTable('level')) {
              $guestLevel = \Illuminate\Support\Facades\DB::table('level')
                  ->whereRaw('LOWER(levelname) = ?', ['guest'])
                  ->first();
              if ($guestLevel && (int)$guestLevel->levelid === (int)$levelid) {
                  $targetRoleId = 0;
              }
          }
          if ($targetRoleId !== null) {
              $rows = \Illuminate\Support\Facades\DB::table('menu_access')
                  ->where('roleid',$targetRoleId)
                  ->get();
              foreach ($rows as $row) {
                  if ($row->allowed) {
                      $allowedMenus[] = $row->menu_key;
                  }
              }
          }
      } else {
          $allowedMenus = ['dashboard','lapangan','pembayaran','riwayat','datauser','laporan','activity','restore','backup','hakakses','pengaturan'];
      }
      if (!in_array('profil',$allowedMenus)) {
          $allowedMenus[] = 'profil';
      }
      if (!in_array('logout',$allowedMenus)) {
          $allowedMenus[] = 'logout';
      }
  }
  function menuAllowed($key,$allowedMenus){
      return in_array($key,$allowedMenus);
  }
  ?>
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2  bg-white my-2" id="sidenav-main">
    <div class="sidenav-header">
      <i class="fas fa-times p-3 cursor-pointer text-dark opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav"></i>
      <a class="navbar-brand px-4 py-3 m-0" href="/home">
         <img src="<?= asset('storage/' . $system->systemlogo) ?>" style="width: 40px; height: 40px;">
        <span class="ms-1 text-sm text-dark"><?= $system->systemname ?></span>
      </a>
    </div>
    <hr class="horizontal dark mt-0 mb-2">
    <div class="collapse navbar-collapse  w-auto " id="sidenav-collapse-main">
      <ul class="navbar-nav">
        <?php if (menuAllowed('dashboard',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/home">
            <i class="material-symbols-rounded opacity-5">dashboard</i>
            <span class="nav-link-text ms-1">Dashboard</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('lapangan',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="lapangan">
            <i class="material-symbols-rounded opacity-5">table_view</i>
            <span class="nav-link-text ms-1">Lapangan</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('pembayaran',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/pembayaran">
            <i class="material-symbols-rounded opacity-5">receipt_long</i>
            <span class="nav-link-text ms-1">Pembayaran</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('riwayat',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/riwayat">
            <i class="material-symbols-rounded opacity-5">history</i>
            <span class="nav-link-text ms-1">Riwayat Booking</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('datauser',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/datauser">
            <i class="material-symbols-rounded opacity-5">folder_shared</i>
            <span class="nav-link-text ms-1">Data User</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('laporan',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/laporan-keuangan">
            <i class="material-symbols-rounded opacity-5">insert_drive_file</i>
            <span class="nav-link-text ms-1">Laporan</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('activity',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/activity-logs">
            <i class="material-symbols-rounded opacity-5">timeline</i>
            <span class="nav-link-text ms-1">Activity Logs</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('restore',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/restore-data">
            <i class="material-symbols-rounded opacity-5">delete_sweep</i>
            <span class="nav-link-text ms-1">Restore Data</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('backup',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/backup-data">
            <i class="material-symbols-rounded opacity-5">sync</i>
            <span class="nav-link-text ms-1">Backup Data</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('hakakses',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/hakakses">
            <i class="material-symbols-rounded opacity-5">build</i>
            <span class="nav-link-text ms-1">Hak Akses</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('pengaturan',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/pengaturan">
            <i class="material-symbols-rounded opacity-5">settings</i>
            <span class="nav-link-text ms-1">Pengaturan</span>
          </a>
        </li>
        <?php } ?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs text-dark font-weight-bolder opacity-5">Account pages</h6>
        </li>
        <?php if (menuAllowed('profil',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/profil">
            <i class="material-symbols-rounded opacity-5">person</i>
            <span class="nav-link-text ms-1">Profile</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('login',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/login">
            <i class="material-symbols-rounded opacity-5">login</i>
            <span class="nav-link-text ms-1">Login</span>
          </a>
        </li>
        <?php } ?>
        <?php if (menuAllowed('logout',$allowedMenus)) { ?>
        <li class="nav-item">
          <a class="nav-link text-dark" href="/logout">
            <i class="material-symbols-rounded opacity-5">login</i>
            <span class="nav-link-text ms-1">Logout</span>
          </a>
        </li>
        <?php } ?>
      </ul>
    </div>

    </div>
  </aside>
