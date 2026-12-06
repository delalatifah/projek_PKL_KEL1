@extends('layouts.admin-claver')

@section('title', 'Tambah Akun Pengguna')
@section('page_title', 'Tambah Akun Pengguna Baru')
@section('page_subtitle', 'Buat kredensial login baru untuk admin, pendidik, tenaga kependidikan, atau peserta didik')

@section('content')
<div style="max-width:780px;margin:0 auto;">
    <div style="background:#FFFFFF;border:1px solid #E2E8F0;border-radius:16px;padding:28px;box-shadow:0 4px 20px rgba(15,23,42,0.03);">

        @if($errors->any())
            <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:13px;">
                <ul style="margin:0;padding-left:18px;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('adminclaver.users.store') }}">
            @csrf

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px;">
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;color:#1E293B;margin-bottom:6px;">Nama Lengkap <span style="color:#EF4444;">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           placeholder="Contoh: Rani Noviawati, S.Pd."
                           style="width:100%;padding:10px 14px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                </div>

                <div>
                    <label style="display:block;font-size:13px;font-weight:600;color:#1E293B;margin-bottom:6px;">Username</label>
                    <input type="text" name="username" value="{{ old('username') }}"
                           placeholder="Contoh: rani.noviawati"
                           style="width:100%;padding:10px 14px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px;">
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;color:#1E293B;margin-bottom:6px;">Alamat Email <span style="color:#EF4444;">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           placeholder="nama@claver.sch.id"
                           style="width:100%;padding:10px 14px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                </div>

                <div>
                    <label style="display:block;font-size:13px;font-weight:600;color:#1E293B;margin-bottom:6px;">Role / Hak Akses <span style="color:#EF4444;">*</span></label>
                    <select name="role_id" required
                            style="width:100%;padding:10px 14px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;background:#FFFFFF;">
                        <option value="">-- Pilih Role Pengguna --</option>
                        @foreach($roleList as $role)
                            <option value="{{ $role->id }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>
                                {{ ucwords(str_replace('_', ' ', $role->name ?? $role->nama_role)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:20px;">
                <div>
                    <label style="display:block;font-size:13px;font-weight:600;color:#1E293B;margin-bottom:6px;">Kata Sandi <span style="color:#EF4444;">*</span></label>
                    <input type="password" name="password" required minlength="6"
                           placeholder="Minimal 6 karakter"
                           style="width:100%;padding:10px 14px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                </div>

                <div>
                    <label style="display:block;font-size:13px;font-weight:600;color:#1E293B;margin-bottom:6px;">Konfirmasi Kata Sandi <span style="color:#EF4444;">*</span></label>
                    <input type="password" name="password_confirmation" required minlength="6"
                           placeholder="Ulangi kata sandi"
                           style="width:100%;padding:10px 14px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                </div>
            </div>

            <div style="margin-bottom:24px;">
                <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;font-size:13.5px;color:#334155;font-weight:500;">
                    <input type="checkbox" name="is_active" value="1" checked style="width:16px;height:16px;accent-color:#14796B;">
                    <span>Aktifkan akun segera setelah dibuat</span>
                </label>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:12px;border-top:1px solid #F1F5F9;padding-top:18px;">
                <a href="{{ route('adminclaver.users.index') }}"
                   style="padding:10px 18px;border:1px solid #CBD5E1;border-radius:10px;color:#475569;text-decoration:none;font-size:13.5px;font-weight:600;">
                    Batal
                </a>
                <button type="submit"
                        style="padding:10px 22px;background:#14796B;border:none;border-radius:10px;color:#FFFFFF;font-size:13.5px;font-weight:600;cursor:pointer;">
                    Simpan Akun User
                </button>
            </div>
        </form>

    </div>
</div>
@endsection