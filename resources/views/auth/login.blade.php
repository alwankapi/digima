<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#4169E1"><title>Masuk — DIGIMA</title><link rel="icon" href="{{ asset('images/digima-logo.png') }}">@vite(['resources/css/login.css','resources/js/app.js'])</head><body>
<main class="page">
  <section class="login-shell" aria-label="Login DIGIMA">
    <aside class="brand-panel" aria-label="Informasi DIGIMA">
      <a class="brand" href="#login" aria-label="DIGIMA — halaman masuk">
        <img class="brand-logo" src="{{ asset('images/digima-logo.png') }}" alt="Logo resmi DIGIMA">
        <span>
          <span class="brand-wordmark">DIGIMA</span>
          <span class="brand-subtitle">Content Planning &amp; Management System</span>
        </span>
      </a>
      <div class="brand-copy">
        <div class="eyebrow"><span class="eyebrow-dot"></span> Content workspace</div>
        <h1>Satu ruang untuk mengelola konten kampus.</h1>
        <p>Rencanakan, kelola produksi, dan pantau proses konten dalam satu workspace yang terpusat.</p>
        <div class="flow" aria-label="Alur kerja konten">
          <div class="flow-step"><div class="flow-num">01</div><div class="flow-label">Perencanaan</div></div>
          <div class="flow-step"><div class="flow-num">02</div><div class="flow-label">Produksi</div></div>
          <div class="flow-step"><div class="flow-num">03</div><div class="flow-label">Publikasi</div></div>
        </div>
      </div>
      <div class="brand-footer"><span class="footer-mark"></span><span>Workspace internal DIGIMA</span></div>
    </aside>

    <section class="form-panel" id="login">
      <div class="form-wrap">
        <div class="form-topline">Akses akun</div>
        <h2>Selamat Datang di DIGIMA</h2>
        <p class="form-intro">Masuk untuk melanjutkan ke sistem pengelolaan konten.</p>

        <div id="formAlert" class="form-alert" role="alert" aria-live="assertive">
          <svg class="alert-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true"><circle cx="10" cy="10" r="8" stroke="currentColor" stroke-width="1.6"/><path d="M10 5.8v4.8M10 13.7h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
          <span id="alertText"></span>
        </div>

        <form id="loginForm" method="POST" action="{{ route('login.store') }}">
          @csrf
          <div class="field">
            <label for="identifier">Email</label>
            <div class="input-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="13" rx="2.2" stroke="currentColor" stroke-width="1.6"/><path d="m5 7 7 5.5L19 7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
              <input id="identifier" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="Masukkan email" required aria-describedby="identifierError" spellcheck="false">
            </div>
            <div class="field-error {{ $errors->has('email') ? 'visible' : '' }}" id="identifierError">{{ $errors->first('email') }}</div>
          </div>

          <div class="field">
            <label for="password">Kata Sandi</label>
            <div class="input-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4.5" y="10" width="15" height="10" rx="2" stroke="currentColor" stroke-width="1.6"/><path d="M8 10V7.2a4 4 0 0 1 8 0V10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M12 14v2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
              <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required aria-describedby="passwordError">
              <button type="button" class="password-toggle" id="togglePassword" aria-label="Tampilkan kata sandi" aria-pressed="false" title="Tampilkan kata sandi">
                <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.6"/></svg>
              </button>
            </div>
            <div class="field-error {{ $errors->has('password') ? 'visible' : '' }}" id="passwordError">{{ $errors->first('password') }}</div>
          </div>

          <button id="submitButton" class="submit-btn" type="submit">
            <span id="buttonText">Masuk</span>
            <span class="spinner" aria-hidden="true"></span>
            <svg class="btn-arrow" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4.5 10h10.8M10.6 5.4l4.7 4.6-4.7 4.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </button>
        </form>

        <div class="security-note">
          <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 2.5 16 5v4.4c0 3.7-2.5 6.5-6 8.1-3.5-1.6-6-4.4-6-8.1V5l6-2.5Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/><path d="m7.4 9.8 1.7 1.7 3.5-3.7" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <span>Gunakan akun DIGIMA yang telah diberikan kepada Anda. Akses sistem mengikuti hak akses akun masing-masing.</span>
        </div>
        <div class="form-footer"><span>DIGIMA</span> &nbsp;·&nbsp; Content Planning &amp; Management System</div>
      </div>
    </section>
  </section>
</main>
</body></html>