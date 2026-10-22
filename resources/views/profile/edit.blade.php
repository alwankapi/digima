@extends('layouts.app')
@section('description', 'Kelola nama dan email yang digunakan untuk akun DIGIMA Anda.')
@section('content')<div class="profile-grid">
        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2>Informasi Pengguna</h2><x-person :user="$user" />
                </div>
            </div>
            <form class="panel-body" method="POST" action="{{ route('profile.update') }}">@csrf @method('PATCH')<div
                    class="field"><label for="name">Nama Pengguna</label><input id="name" name="name"
                        value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name"
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                    @error('name')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>
                <div class="field"><label for="email">Email</label><input id="email" name="email" type="email"
                        value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email"
                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"><small>Email ini digunakan untuk masuk
                        ke DIGIMA.</small>
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>
                @if ($errors->any())
                    <p class="field-error" role="alert">Periksa data sebelum menyimpan.</p>
                @endif
                <div class="actions">
                    <a href="{{ route(auth()->user()->role->value . '.dashboard') }}" class="btn">Batal</a><button class="btn btn-primary"
                        data-saving>Simpan Perubahan</button>
                </div>
            </form>
        </section>
        <section class="panel">
            <div class="panel-head">
                <h2>Akses dan Peran</h2><x-icon name="lock" />
            </div>
            <div class="panel-body">
                <dl style="margin:0">
                    <div class="data-row">
                        <dt>Role</dt>
                        <dd>{{ $user->role->label() }}</dd>
                    </div>
                    <div class="data-row">
                        <dt>Status akun</dt>
                        <dd><span class="badge success">Aktif</span></dd>
                    </div>
                    @if ($user->role === \App\UserRole::AdminSocialMedia)
                        <div class="data-row">
                            <dt>Akses kampus</dt>
                            <dd>{{ $user->campuses->pluck('code')->join(', ') ?: 'Belum ditetapkan' }}</dd>
                        </div>
                        @endif @if ($user->affiliation)
                            <div class="data-row">
                                <dt>Afiliasi</dt>
                                <dd>{{ $user->affiliation }}</dd>
                            </div>
                        @endif
                </dl>
                <p class="small muted" style="margin-top:18px">Perubahan role dan akses kampus dikelola oleh Super Admin.
                </p>
            </div>
        </section>
</div>@endsection
