<body class="g-sidenav-show  bg-gray-100">

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">

    <br>
      <h4 style="text-align: center;">Pengaturan Website</h4>

<form class="form" action="/pengaturan/update" method="POST" enctype="multipart/form-data">
    @csrf   
        <div class="card" style="padding-left: 50px; margin-right: 20px; margin-left: 10px; margin-top: 15px;">
          <br>
              <div class="col-md-6 col-12">
                <input type="hidden" name="systemid" value="<?= $system->systemid ?>">

                    <label>Website Name</label> <br>
                <div class="input-group input-group-outline">
                    <input type="text" id="first-name-column" class="form-control" value="<?= $system->systemname ?>" name="name">
                </div>
            </div><br>
            <div class="col-md-6 col-12">
                    <label for="city-column">Website Address</label>
                <div class="input-group input-group-outline ">
                    <input type="text" id="city-column" class="form-control" value="<?= $system->systemaddress ?>" name="address">
                </div>
            </div><br>
            <div class="col-md-6 col-12">
                    <label for="country-floating">Website Manager</label>
                <div class="input-group input-group-outline">
                    <input type="text" id="country-floating" class="form-control" name="manager" value="<?= $system->systemmanager ?>">
                </div>
            </div><br>
            <div class="col-md-6 col-12">
                    <label for="company-column">Website Contact</label>
                <div class="input-group input-group-outline">
                    <input type="text" id="company-column" class="form-control" name="contact" value="<?= $system->systemcontact ?>">
                </div>
            </div><br>
            <div class="col-md-6 col-12">
                    <label for="company-column">Website Bank</label>
                <div class="input-group input-group-outline">
                    <input type="text" id="company-column" class="form-control" name="bank" value="<?= $system->systembank ?>">
                </div>
            </div><br>
            <div class="col-md-6 col-12">
                    <label for="last-name-column">Website Logo</label>
                <div class="input-group input-group-outline">
                    <input type="file" class="image-preview-filepond" name="logo">
                </div>
            </div><br>
            <div class="col-md-6 col-12">
                    <label> Current Logo </label>
                <div class="input-group input-group-outline">
                    <img src="<?= asset('storage/' . $system->systemlogo) ?>" style="width: 100px;">
                </div>
            </div>

            <div class="col-12 d-flex justify-content-center">
                <button type="submit" class="btn bg-gradient-dark w-40 my-4 mb-1">Save</button>
            </div>
            <br>
        </div>
</form>

</main>
</body>