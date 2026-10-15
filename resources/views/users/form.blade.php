@extends('layouts.app')

@section('description', 'Atur informasi akun, peran, dan akses pengguna sesuai ketentuan DIGIMA.')

@section('content')
<section class="panel form-panel">
  <div class="panel-head">
    <h2>{{ $title }}</h2>
    <a class="btn" href="{{ $managedUser->exists ? route('users.show', $managedUser) : route('users.index') }}">Batal</a>
  </div>

  <form method="POST" action="{{ $managedUser->exists ? route('users.update', $managedUser) : route('users.store') }}" class="panel-body">
    @csrf

    @if($managedUser->exists)
      @method('PATCH')
    @endif

    <div class="form-grid">
      <!-- Nama Pengguna -->
      <div class="field">
        <label for="name">Nama Pengguna</label>
        <input
          id="name"
          name="name"
          value="{{ old('name', $managedUser->name) }}"
          required
          aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
        >
        @error('name')
          <span class="field-error">{{ $message }}</span>
        @enderror
      </div>

      <!-- Email -->
      <div class="field">
        <label for="email">Email</label>
        <input
          id="email"
          type="email"
          name="email"
          value="{{ old('email', $managedUser->email) }}"
          required
          aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
        >
        @error('email')
          <span class="field-error">{{ $message }}</span>
        @enderror
      </div>

      <!-- Role -->
      <div class="field">
        <label for="role">Role</label>
        <select id="role" name="role" required data-role-select>
          @foreach($roles as $role)
            <option value="{{ $role->value }}" @selected(old('role', $managedUser->role?->value) === $role->value)>
              {{ $role->label() }}
            </option>
          @endforeach
        </select>
        @error('role')
          <span class="field-error">{{ $message }}</span>
        @enderror
      </div>

      <!-- Afiliasi -->
      <div class="field">
        <label for="affiliation">Afiliasi</label>
        <select id="affiliation" name="affiliation" data-affiliation-field>
          <option value="">Tidak ada</option>
          <option value="Rankpillar" @selected(old('affiliation', $managedUser->affiliation) === 'Rankpillar')>
            Rankpillar
          </option>
        </select>
        <small>Hanya untuk Content Planner atau Editor.</small>
        @error('affiliation')
          <span class="field-error">{{ $message }}</span>
        @enderror
      </div>

      <!-- Akses Kampus -->
      <div class="field campus-field" data-campus-field>
        <label for="campuses">Akses Kampus</label>
        <select id="campuses" name="campuses[]" multiple size="3">
          @foreach($campuses as $campus)
            <option value="{{ $campus->id }}" @selected(in_array($campus->id, old('campuses', $managedUser->campuses->modelKeys())))>
              {{ $campus->code }} — {{ $campus->name }}
            </option>
          @endforeach
        </select>
        <small>Wajib untuk Admin Social Media.</small>
        @error('campuses')
          <span class="field-error">{{ $message }}</span>
        @enderror
      </div>

      <!-- Status Akun -->
      <div class="field">
        <label for="is_active">Status Akun</label>
        <input type="hidden" name="is_active" value="0">
        <select id="is_active" name="is_active">
          <option value="1" @selected(old('is_active', $managedUser->is_active) == 1)>Aktif</option>
          <option value="0" @selected(old('is_active', $managedUser->is_active) == 0)>Nonaktif</option>
        </select>
      </div>

      <!-- Password -->
      <div class="field">
        <label for="password">
          {{ $managedUser->exists ? 'Kata Sandi Baru' : 'Kata Sandi' }}
        </label>
        <input
          id="password"
          type="password"
          name="password"
          {{ $managedUser->exists ? '' : 'required' }}
        >
        <small>
          {{ $managedUser->exists ? 'Kosongkan jika tidak ingin mengganti kata sandi.' : 'Minimal 12 karakter.' }}
        </small>
        @error('password')
          <span class="field-error">{{ $message }}</span>
        @enderror
      </div>

      <!-- Konfirmasi Password -->
      <div class="field">
        <label for="password_confirmation">Konfirmasi Kata Sandi</label>
        <input
          id="password_confirmation"
          type="password"
          name="password_confirmation"
          {{ $managedUser->exists ? '' : 'required' }}
        >
      </div>
    </div>

    <!-- Actions -->
    <div class="actions">
      <a class="btn" href="{{ $managedUser->exists ? route('users.show', $managedUser) : route('users.index') }}">
        Batal
      </a>
      <button class="btn btn-primary">
        {{ $managedUser->exists ? 'Simpan Perubahan' : 'Simpan Pengguna' }}
      </button>
    </div>
  </form>
</section>
@endsection
