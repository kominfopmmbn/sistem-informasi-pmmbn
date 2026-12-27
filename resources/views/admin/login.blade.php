@extends('admin.layouts.guest')

@section('title', 'Masuk')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/@form-validation/form-validation.css') }}" />
  <link rel="stylesheet" href="{{ asset('assets/vendor/css/pages/page-auth.css') }}" />
@endpush

@section('content')
  <!-- Content -->

  <div class="authentication-wrapper authentication-cover">
    <!-- Logo -->
    <a href="{{ route('home.index') }}" class="app-brand auth-cover-brand gap-2">
      <span class="app-brand-logo demo">
        <img src="{{ asset('assets/img/logo/pmmbn.png') }}" alt="PMMBN" class="img-fluid" width="40">
      </span>
      <span class="app-brand-text demo text-heading fw-bold">PMMBN</span>
    </a>
    <!-- /Logo -->
    <div class="authentication-inner row m-0">
      <!-- /Left Text -->
      <div class="d-none d-lg-flex col-lg-7 col-xl-8 align-items-center p-5">
        <div class="w-100 d-flex justify-content-center">
          <img
            src="{{ asset('assets/img/illustrations/boy-with-rocket-light.png') }}"
            class="img-fluid"
            alt=""
            width="700"
            data-app-dark-img="illustrations/boy-with-rocket-dark.png"
            data-app-light-img="illustrations/boy-with-rocket-light.png" />
        </div>
      </div>
      <!-- /Left Text -->

      <!-- Login -->
      <div class="d-flex col-12 col-lg-5 col-xl-4 align-items-center authentication-bg p-sm-12 p-6">
        <div class="w-px-400 mx-auto mt-sm-12 mt-8">
          <h4 class="mb-1">Masuk ke panel admin</h4>
          <p class="mb-6">Gunakan email dan password akun pengurus Anda.</p>

          @if (session('error'))
            <div class="alert alert-danger" role="alert">
              {{ session('error') }}
            </div>
          @endif
          <form id="formAuthentication" class="mb-6" action="{{ route('admin.auth.loginPost') }}" method="POST">
            @csrf
            <div class="mb-6 form-control-validation">
              <label for="email" class="form-label">Email</label>
              <input
                type="email"
                class="form-control @error('email') is-invalid @enderror"
                id="email"
                name="email"
                placeholder="Masukkan email"
                autocomplete="username"
                value="{{ old('email') }}"
                autofocus />
              @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>
            <div class="form-password-toggle form-control-validation">
              <label class="form-label" for="password">Password</label>
              <div class="input-group input-group-merge">
                <input
                  type="password"
                  id="password"
                  class="form-control @error('password') is-invalid @enderror"
                  name="password"
                  autocomplete="current-password"
                  placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                  />
                <span class="input-group-text cursor-pointer"><i class="icon-base bx bx-hide"></i></span>
              </div>
              @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
              @enderror
            </div>
            <div class="form-check my-7">
              <input class="form-check-input" type="checkbox" id="remember-me" name="remember-me" value="1" @checked(old('remember-me')) />
              <label class="form-check-label" for="remember-me">Ingat saya</label>
            </div>
            <button type="submit" class="btn btn-primary d-grid w-100">Masuk</button>
          </form>

          <p class="text-center mb-0">Lupa password? Hubungi Administrator untuk mengaturnya ulang.</p>
        </div>
      </div>
      <!-- /Login -->
    </div>
  </div>

  <!-- / Content -->
@endsection

@push('scripts')
  <script src="{{ asset('assets/vendor/libs/@form-validation/popular.js') }}"></script>
  <script src="{{ asset('assets/vendor/libs/@form-validation/bootstrap5.js') }}"></script>
  <script src="{{ asset('assets/vendor/libs/@form-validation/auto-focus.js') }}"></script>
  <script src="{{ asset('assets/js/pages-auth.js') }}"></script>
@endpush
