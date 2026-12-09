@extends('layouts.admin-claver')

@section('title', 'Role & Hak Akses Sistem (RBAC)')
@section('page_title', 'Role & Hak Akses Sistem (RBAC)')
@section('page_subtitle', 'Konfigurasi matriks wewenang per peran dan penambahan role baru oleh Super Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/hak_akses/hak_akses_index.css') }}">
@endpush

@section('content')
<div class="rbac-page">

    {{-- NOTIFIKASI SUKSES --}}
    @if(session('success'))
        <div class="rbac-alert-success" style="background:#F0FDFA; border:1px solid #99F6E4; color:#0F766E; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- NOTIFIKASI ERROR --}}
    @if(session('error'))
        <div class="rbac-alert-error" style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- ==================== 1. ROLE SELECTOR CARDS ==================== --}}
    <section class="role-cards-grid anim-fade-up" style="--delay: 0.04s;">
        @foreach($roleList as $key => $role)
            @php
                $isSelected = $selectedRoleKey === $key;
            @endphp

            <a href="{{ route('adminclaver.hak_akses.index', ['role' => $key]) }}"
               class="role-card {{ $isSelected ? 'selected' : '' }}">

                <div class="rc-head">
                    <div class="rc-shield {{ $isSelected ? 'solid-teal' : $role['theme'] }}">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <div class="rc-meta">
                        <h3>{{ $role['nama'] }}</h3>
                        <span class="{{ $isSelected ? 'text-teal' : '' }}">{{ $role['pengguna'] }} Pengguna</span>
                    </div>
                </div>

                <div>
                    @if($isSelected)
                        <span class="rc-badge editing">Sedang Diedit</span>
                    @else
                        <span class="rc-badge {{ $role['theme'] }}">{{ $role['badge'] }}</span>
                    @endif
                </div>
            </a>
        @endforeach

        {{-- KARTU TAMBAH ROLE BARU --}}
        <a href="{{ route('adminclaver.hak_akses.create') }}"
           class="add-role-card"
           style="text-decoration: none;">
            <div class="add-role-circle">
                <i class="fa-solid fa-plus"></i>
            </div>
            <strong>+ Tambah Role Baru</strong>
            <span>Buat peran khusus</span>
        </a>
    </section>

    {{-- ==================== 2. MATRIKS IZIN MODUL ==================== --}}
    <form method="POST"
          action="{{ route('adminclaver.hak_akses.update', $selectedRoleKey) }}"
          class="matrix-card anim-fade-up"
          style="--delay: 0.12s;"
          id="rbacMatrixForm">
        @csrf
        @method('PUT')

        {{-- HEADER MATRIKS --}}
        <div class="matrix-header">
            <div>
                <h2>Matriks Izin Modul: <span class="text-teal">{{ $activeRole['nama'] }}</span></h2>
                <p>Centang hak akses yang diizinkan untuk {{ strtolower($activeRole['desc']) }}</p>
            </div>

            <div class="matrix-actions">
                @if(!in_array(strtolower($selectedRoleKey), ['admin', 'admin_claver', 'super_admin']))
                    <button type="button"
                            onclick="confirmDeleteRole()"
                            style="padding:9px 14px; border-radius:10px; border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; font-size:13px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Hapus Role</span>
                    </button>
                @endif

                <a href="{{ route('adminclaver.hak_akses.create') }}"
                   class="btn-outline-teal"
                   style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Role</span>
                </a>

                <button type="submit" class="btn-solid-teal">
                    Simpan Perubahan
                </button>
            </div>
        </div>

        {{-- TABEL MATRIKS --}}
        <div class="table-responsive">
            <table class="rbac-table">
                <thead>
                    <tr>
                        <th>MODUL & FITUR SISTEM</th>
                        <th class="text-center">LIHAT (READ)</th>
                        <th class="text-center">TAMBAH (CREATE)</th>
                        <th class="text-center">UBAH (UPDATE)</th>
                        <th class="text-center">HAPUS (DELETE)</th>
                        <th class="text-center">EXPORT</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($modules as $mod)
                        <tr>
                            <td>
                                <div class="mod-info">
                                    <strong>{{ $mod['nama'] }}</strong>
                                    <span>{{ $mod['desc'] }}</span>
                                </div>
                            </td>

                            @foreach(['read', 'create', 'update', 'delete', 'export'] as $action)
                                @php
                                    $state = $mod['actions'][$action];
                                @endphp
                                <td class="text-center">
                                    @if($state === null)
                                        <span class="dash-na">—</span>
                                    @else
                                        <label class="rbac-checkbox">
                                            <input type="hidden"
                                                   name="permissions[{{ $mod['key'] }}][{{ $action }}]"
                                                   value="0">
                                            <input type="checkbox"
                                                   name="permissions[{{ $mod['key'] }}][{{ $action }}]"
                                                   value="1"
                                                   data-action="{{ $action }}"
                                                   data-default="{{ $state ? '1' : '0' }}"
                                                   {{ $state ? 'checked' : '' }}>
                                            <span class="checkmark">
                                                <i class="fa-solid fa-check"></i>
                                            </span>
                                        </label>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- WARNING NOTICE BAR --}}
        <div class="rbac-warning-box">
            <span class="warn-icon"><i class="fa-solid fa-exclamation"></i></span>
            <p>
                Perubahan hak akses pada peran <strong>{{ $activeRole['nama'] }}</strong> akan langsung berlaku bagi {{ $activeRole['pengguna'] }} pengguna terkait.
            </p>
        </div>

        {{-- PRESET CEPAT FOOTER --}}
        <div class="preset-bar">
            <span>Preset Cepat:</span>
            <button type="button" class="preset-link teal" id="presetAll">Pilih Semua Izin</button>
            <span class="sep">•</span>
            <button type="button" class="preset-link teal" id="presetReadOnly">Hanya Mode Baca (Read-Only)</button>
            <span class="sep">•</span>
            <button type="button" class="preset-link red" id="presetDefault">Reset ke Default</button>
        </div>
    </form>

    {{-- FORM TERSEMBUNYI UNTUK HAPUS ROLE --}}
    <form id="deleteRoleForm"
          method="POST"
          action="{{ route('adminclaver.hak_akses.destroy_role', $selectedRoleKey) }}"
          style="display:none;">
        @csrf
        @method('DELETE')
    </form>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkboxes = document.querySelectorAll('#rbacMatrixForm input[type="checkbox"]');

    document.getElementById('presetAll')?.addEventListener('click', () => {
        checkboxes.forEach(cb => cb.checked = true);
    });

    document.getElementById('presetReadOnly')?.addEventListener('click', () => {
        checkboxes.forEach(cb => {
            cb.checked = (cb.dataset.action === 'read');
        });
    });

    document.getElementById('presetDefault')?.addEventListener('click', () => {
        checkboxes.forEach(cb => {
            cb.checked = (cb.dataset.default === '1');
        });
    });
});

function confirmDeleteRole() {
    if (confirm('Yakin ingin menghapus role "{{ $activeRole['nama'] }}" secara permanen? Konfigurasi matriks izin role ini juga akan dihapus.')) {
        document.getElementById('deleteRoleForm').submit();
    }
}
</script>
@endpush