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
                  <h4 class="text-white font-weight-bolder text-center mt-2 mb-0">Login</h4>

                </div>
              </div>
              <div class="card-body">
                @if(session('error'))
                    <div class="alert alert-danger text-white">
                        {{ session('error') }}
                    </div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success text-white">
                        {{ session('success') }}
                    </div>
                @endif
                <form role="form" class="text-start" action="/login/proses" method="post" id="loginForm">
                  @csrf
                  <div class="input-group input-group-outline my-3">
                    <input type="email" class="form-control" name="email" placeholder="Email" required>
                  </div>
                  <div class="input-group input-group-outline mb-3">
                    <input type="password" class="form-control" name="password" placeholder="Password" required>
                  </div>
                  <input type="hidden" name="lat" id="loginLat">
                  <input type="hidden" name="lng" id="loginLng">

                  {{-- CAPTCHA OTOMATIS BERDASARKAN KONEKSI (Hanya muncul jika attempts >= 2) --}}
                  @if($attempts >= 2)
                      @if(session('is_device_online'))
                          {{-- ONLINE MODE --}}
                          <div class="mb-3">
                              <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
                              @error('g-recaptcha-response')
                                  <div class="text-danger small">{{ $message }}</div>
                              @enderror
                          </div>
                          <script src="https://www.google.com/recaptcha/api.js" async defer></script>
                      @else
                          {{-- OFFLINE MODE --}}
                          @if(session('captcha_type_login') === 'math')
                          <div class="mb-3">
                              <label class="form-label">What is {{ $a }} + {{ $b }} ? (Offline Mode)</label>
                              <input type="text" class="form-control form-control-lg" name="captcha" placeholder="Answer" required>
                              @error('captcha')
                                  <div class="text-danger small">{{ $message }}</div>
                              @enderror
                          </div>
                          @endif
                      @endif
                  @endif

                  <div class="form-check form-switch d-flex align-items-center mb-3">
                    <input class="form-check-input" type="checkbox" id="rememberMe" checked>
                    <label class="form-check-label mb-0 ms-3" for="rememberMe">Remember me</label>
                  </div>
                  <div class="text-center">
                    <button type="submit" class="btn bg-gradient-dark w-100 my-4 mb-2">Login</button>
                  </div>
                  <p class="text-sm text-center">
                    <a href="/lupa-password" class="text-primary text-gradient font-weight-bold">Lupa password?</a>
                  </p>
                  <p class="mt-4 text-sm text-center">
                    Tidak mempunyai akun?
                    <a href="/register" class="text-primary text-gradient font-weight-bold">Register</a>
                  </p>
                </form>
              </div>
            </div>
          </div>
        </div>
  </main>
  <script>
  document.addEventListener('DOMContentLoaded', function() {
    if (!navigator.geolocation) {
      return;
    }
    var latInput = document.getElementById('loginLat');
    var lngInput = document.getElementById('loginLng');
    if (!latInput || !lngInput) {
      return;
    }
    navigator.geolocation.getCurrentPosition(function(pos) {
      if (!pos || !pos.coords) return;
      latInput.value = pos.coords.latitude || '';
      lngInput.value = pos.coords.longitude || '';
    });
  });
  </script>
