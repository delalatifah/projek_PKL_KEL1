@extends('layouts.admin-claver')

@section('title', 'Manajemen User & Akun Sistem')
@section('page_title', 'Manajemen User & Akun Sistem')
@section('page_subtitle', 'Kelola kredensial login, status aktivasi akun, reset kata sandi, dan keamanan akses')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/users/users_index.css') }}">
@endpush

@section('content')
@php
    $roleTabs = [
        ''      => 'Semua',
        'admin' => 'Admin',
        'guru'  => 'Guru',
        'siswa' => 'Siswa',
    ];

    $avatarThemes = ['teal', 'blue', 'purple', 'orange', 'amber', 'slate', 'pink'];
    $userPertama  = $users->first();
@endphp

<div class="users-page">

    {{-- ALERT NOTIFIKASI --}}
    @if(session('success'))
        <div style="background:#ECFDF5;border:1px solid #A7F3D0;color:#065F46;padding:12px 16px;border-radius:12px;margin-bottom:16px;display:flex;align-items:center;gap:10px;font-size:13.5px;font-weight:500;">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:12px 16px;border-radius:12px;margin-bottom:16px;display:flex;align-items:center;gap:10px;font-size:13.5px;font-weight:500;">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- ==================== 1. KPI SUMMARY CARDS ==================== --}}
    <section class="users-kpi-grid anim-fade-up" style="--delay: 0.04s;">
        {{-- KARTU 1: TOTAL AKUN --}}
        <div class="ukpi-card">
            <div class="ukpi-icon teal">
                <i class="fa-regular fa-user"></i>
            </div>
            <div class="ukpi-info">
                <span>Total Akun Terdaftar</span>
                <strong>{{ number_format($totalAkun ?? 0, 0, ',', '.') }}</strong>
            </div>
        </div>

        {{-- KARTU 2: SEDANG ONLINE --}}
        <div class="ukpi-card">
            <div class="ukpi-icon green">
                <span class="online-ring"></span>
            </div>
            <div class="ukpi-info">
                <span>Sedang Online</span>
                <strong class="text-green">{{ number_format($sedangOnline ?? 0, 0, ',', '.') }} User</strong>
            </div>
        </div>

        {{-- KARTU 3: PERMINTAAN RESET --}}
        <div class="ukpi-card">
            <div class="ukpi-icon amber">
                <i class="fa-solid fa-lock"></i>
            </div>
            <div class="ukpi-info">
                <span>Permintaan Reset</span>
                <strong class="text-amber">{{ number_format($mintaReset ?? 0, 0, ',', '.') }} Akun</strong>
            </div>
        </div>

        {{-- KARTU 4: AKUN NONAKTIF / BLOKIR --}}
        <div class="ukpi-card">
            <div class="ukpi-icon red">
                <i class="fa-solid fa-ban"></i>
            </div>
            <div class="ukpi-info">
                <span>Akun Nonaktif / Blokir</span>
                <strong class="text-red">{{ number_format($akunNonaktif ?? 0, 0, ',', '.') }} Akun</strong>
            </div>
        </div>
    </section>

    {{-- ==================== 2. TOOLBAR & FILTER ==================== --}}
    <section class="users-toolbar anim-fade-up" style="--delay: 0.09s;">
        <div class="toolbar-left">
            <form method="GET" action="{{ route('adminclaver.users.index') }}" class="user-search-box">
                @if(request()->filled('kategori'))
                    <input type="hidden" name="kategori" value="{{ request('kategori') }}">
                @endif
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari username, nama, atau email..."
                       autocomplete="off">
            </form>

            <div class="role-filter-pills">
                @foreach($roleTabs as $val => $label)
                    <a href="{{ route('adminclaver.users.index', array_merge(request()->except('page'), ['kategori' => $val ?: null])) }}"
                       class="r-pill {{ request('kategori', '') === $val ? 'active' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="toolbar-right">
            <button type="button" class="btn-generate-massal" id="btnOpenGenerateMassal">
                <i class="fa-solid fa-wand-magic-sparkles"></i> Generate Massal
            </button>
            <a href="{{ route('adminclaver.users.create') }}" class="btn-add-user">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah User</span>
            </a>
        </div>
    </section>

    {{-- ==================== 3. WORKSPACE 2 KOLOM ==================== --}}
    <div class="users-workspace">

        {{-- KOLOM KIRI: TABEL PENGGUNA --}}
        <div class="users-table-card anim-fade-up" style="--delay: 0.14s;">
            <div class="table-responsive">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>PENGGUNA & USERNAME</th>
                            <th>ROLE</th>
                            <th>LOGIN TERAKHIR</th>
                            <th>STATUS</th>
                            <th class="text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $index => $u)
                            @php
                                $theme   = $avatarThemes[$index % count($avatarThemes)];
                                $inisial = collect(explode(' ', preg_replace('/,.*$/', '', $u->name)))
                                    ->filter()->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'US';

                                $roleKey = strtolower($u->claverRole?->name ?? $u->role?->name ?? 'user');
                                $roleDisplay = match($roleKey) {
                                    'admin', 'admin_claver'    => ['text' => 'Super Admin', 'class' => 'role-super'],
                                    'kepegawaian'              => ['text' => 'Kepegawaian', 'class' => 'role-operator'],
                                    'kesiswaan'                => ['text' => 'Kesiswaan',   'class' => 'role-operator'],
                                    'kepsek', 'kepala_sekolah' => ['text' => 'Kepsek',      'class' => 'role-guru'],
                                    'guru'                     => ['text' => 'Guru & Wali', 'class' => 'role-guru'],
                                    default                    => ['text' => 'Siswa',       'class' => 'role-siswa'],
                                };

                                $username = $u->username ?? explode('@', $u->email)[0];
                                $isAktif  = (bool) ($u->is_active ?? true);
                                $userCode = 'USR-' . str_pad($u->id, 3, '0', STR_PAD_LEFT);

                                $sessionsCollection = collect($u->device_sessions ?? []);
                                $firstSession = $sessionsCollection->first();

                                $lastLoginText = $u->last_login_at
                                    ? \Carbon\Carbon::parse($u->last_login_at)->translatedFormat('d M Y, H:i')
                                    : ($firstSession['last'] ?? 'Belum pernah login');

                                $deviceText = !$isAktif
                                    ? 'Nonaktif'
                                    : ($firstSession['device'] ?? 'Belum ada sesi aktif');

                                $gantiSandiText = $u->ganti_sandi_text
                                    ?? ($u->updated_at ? $u->updated_at->diffForHumans() : 'Baru dibuat');
                            @endphp

                            <tr class="user-row {{ $index === 0 ? 'selected' : '' }}"
                                data-id="{{ $u->id }}"
                                data-name="{{ $u->name }}"
                                data-username="{{ $username }}"
                                data-inisial="{{ $inisial }}"
                                data-code="{{ $userCode }}"
                                data-aktif="{{ $isAktif ? '1' : '0' }}"
                                data-ganti-sandi="{{ $gantiSandiText }}"
                                data-sessions='@json($sessionsCollection)'
                                data-toggle-url="{{ route('adminclaver.users.toggle_status', $u->id) }}"
                                data-reset-url="{{ route('adminclaver.users.reset_password', $u->id) }}">

                                {{-- PENGGUNA & USERNAME --}}
                                <td>
                                    <div class="u-identity">
                                        <div class="u-avatar-wrap">
                                            <div class="u-avatar {{ $isAktif ? $theme : 'disabled' }}">
                                                {{ $inisial }}
                                            </div>
                                            <span class="u-dot {{ $isAktif ? 'online' : 'offline' }}"></span>
                                        </div>

                                        <div class="u-meta">
                                            <strong class="{{ !$isAktif ? 'text-muted' : '' }}">{{ $u->name }}</strong>
                                            <span class="{{ $index === 0 ? 'text-teal' : '' }}">
                                                {{ '@' . $username }} • {{ $isAktif ? $u->email : 'Akun Dinonaktifkan' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                {{-- ROLE --}}
                                <td>
                                    <span class="role-badge {{ $roleDisplay['class'] }}">
                                        {{ $roleDisplay['text'] }}
                                    </span>
                                </td>

                                {{-- LOGIN TERAKHIR --}}
                                <td>
                                    <div class="login-time">{{ $lastLoginText }}</div>
                                    <div class="login-device">{{ $deviceText }}</div>
                                </td>

                                {{-- TOGGLE STATUS --}}
                                <td>
                                    <form method="POST" action="{{ route('adminclaver.users.toggle_status', $u->id) }}" class="inline-form">
                                        @csrf
                                        @method('PATCH')
                                        <label class="switch-toggle" title="{{ $isAktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}">
                                            <input type="checkbox" {{ $isAktif ? 'checked' : '' }} onchange="this.form.submit()">
                                            <span class="slider"></span>
                                        </label>
                                    </form>
                                </td>

                                {{-- AKSI --}}
                                <td>
                                    <div class="u-actions">
                                        <form method="POST" action="{{ route('adminclaver.users.reset_password', $u->id) }}" class="inline-form">
                                            @csrf
                                            <button type="submit"
                                                    class="btn-u-icon lock"
                                                    title="Reset Kata Sandi ke Default"
                                                    onclick="return confirm('Reset password {{ $u->name }} menjadi password123?')">
                                                <i class="fa-solid fa-lock"></i>
                                            </button>
                                        </form>

                                        <a href="{{ route('adminclaver.users.edit', $u->id) }}"
                                           class="btn-u-icon edit"
                                           title="Edit Pengguna">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="u-empty">
                                    Belum ada data akun pengguna yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            @if($users->total() > 0)
                <div class="users-pagination">
                    <div class="upag-info">
                        Menampilkan <strong>{{ $users->firstItem() }} - {{ $users->lastItem() }}</strong>
                        dari <strong>{{ number_format($users->total(), 0, ',', '.') }}</strong> akun pengguna
                    </div>

                    <div class="upag-controls">
                        @foreach($users->getUrlRange(max(1, $users->currentPage() - 1), min($users->lastPage(), $users->currentPage() + 1)) as $page => $url)
                            <a href="{{ $url }}" class="upag-btn {{ $page == $users->currentPage() ? 'active' : '' }}">
                                {{ $page }}
                            </a>
                        @endforeach

                        @if($users->hasMorePages())
                            <a href="{{ $users->nextPageUrl() }}" class="upag-btn next">Next</a>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        {{-- KOLOM KANAN: PANEL KEAMANAN & SESI PERANGKAT (100% DATA REAL) --}}
        <aside class="user-inspector-card anim-fade-up" style="--delay: 0.18s;">
            @php
                $initName       = $userPertama?->name ?? 'Belum Ada User';
                $initUsername   = $userPertama ? ($userPertama->username ?? explode('@', $userPertama->email)[0]) : '-';
                $initInisial    = collect(explode(' ', preg_replace('/,.*$/', '', $initName)))->filter()->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'US';
                $initCode       = 'USR-' . str_pad($userPertama?->id ?? 0, 3, '0', STR_PAD_LEFT);
                $initAktif      = (bool) ($userPertama?->is_active ?? true);
                $initSessions   = collect($userPertama?->device_sessions ?? []);
                $initGantiSandi = $userPertama?->ganti_sandi_text
                    ?? ($userPertama?->updated_at ? $userPertama->updated_at->diffForHumans() : '-');
            @endphp

            {{-- PROFIL TENGAH --}}
            <div class="inspector-profile">
                <div class="insp-avatar" id="inspAvatar">{{ $initInisial }}</div>
                <h3 id="inspName">{{ $initName }}</h3>
                <p id="inspMeta">{{ '@' . $initUsername }} • ID #{{ $initCode }}</p>
                <span class="security-pill" id="inspSecurityPill">
                    {{ $initAktif ? 'Akun Aktif • Terverifikasi' : 'Akun Nonaktif' }}
                </span>
            </div>

            {{-- KEAMANAN & SESI PERANGKAT (DINAMIS DARI TABEL SESSIONS) --}}
            <div class="insp-section">
                <h4>Keamanan & Sesi Perangkat</h4>

                <div id="inspDeviceList">
                    @forelse($initSessions as $sess)
                        <div class="device-box {{ !empty($sess['is_current']) ? 'active' : '' }}">
                            <div>
                                <strong>{{ $sess['device'] }}</strong>
                                <span>
                                    {{ !empty($sess['is_current']) ? 'Sesi Aktif Sekarang' : 'Terakhir aktif: ' . $sess['last'] }}
                                    • IP {{ $sess['ip'] }}
                                </span>
                            </div>

                            @if(empty($sess['is_current']))
                                <form method="POST" action="{{ $sess['kick_url'] }}" style="margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-kick" onclick="return confirm('Keluarkan sesi perangkat ini?')">
                                        Keluarkan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="device-box">
                            <div>
                                <strong>Tidak ada sesi perangkat aktif</strong>
                                <span>Akun ini belum login atau seluruh sesi telah keluar.</span>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- KEBIJAKAN KREDENSIAL --}}
            <div class="insp-section">
                <h4>Kebijakan Kredensial</h4>

                <div class="policy-row">
                    <span>Pembaruan Akun / Sandi</span>
                    <strong id="inspGantiSandi">{{ $initGantiSandi }}</strong>
                </div>

                <div class="policy-row">
                    <span>Status Akses Login</span>
                    <strong class="text-teal" id="inspStatusAkses">{{ $initAktif ? 'Diizinkan' : 'Diblokir' }}</strong>
                </div>

                <div class="policy-row">
                    <span>Perangkat Terhubung</span>
                    <strong class="text-green" id="inspJumlahSesi">{{ $initSessions->count() }} Perangkat</strong>
                </div>
            </div>

            {{-- TOMBOL AKSI KEAMANAN --}}
            <div class="insp-actions">
                <form method="POST"
                      action="{{ $userPertama ? route('adminclaver.users.reset_password', $userPertama->id) : '#' }}"
                      id="inspResetForm">
                    @csrf
                    <button type="submit" class="btn-insp-amber"
                            onclick="return confirm('Reset kata sandi akun terpilih menjadi password123?')">
                        Kirim Tautan Reset Password
                    </button>
                </form>

                <form method="POST"
                      action="{{ $userPertama ? route('adminclaver.users.toggle_status', $userPertama->id) : '#' }}"
                      id="inspToggleForm">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-insp-red" id="inspToggleBtn">
                        {{ $initAktif ? 'Nonaktifkan Sementara Akun' : 'Aktifkan Kembali Akun' }}
                    </button>
                </form>
            </div>
        </aside>

    </div>

</div>

{{-- MODAL GENERATE MASSAL RESPONSIF --}}
<div id="modalGenerateMassal" class="gm-backdrop" aria-hidden="true">
    <div class="gm-dialog" role="dialog" aria-modal="true" aria-labelledby="gmTitle">
        <div class="gm-header">
            <h3 id="gmTitle">Generate Akun Massal</h3>
            <button type="button" class="gm-close" id="btnCloseGenerateMassal" aria-label="Tutup">&times;</button>
        </div>

        <p class="gm-desc">
            Sistem akan membuatkan akun login otomatis untuk data master yang <strong>belum memiliki akun</strong> (email yang sudah terdaftar dilewati otomatis).
        </p>

        <form method="POST" action="{{ route('adminclaver.users.generate_massal') }}" id="formGenerateMassal">
            @csrf

            <label class="gm-option active">
                <input type="radio" name="target" value="guru" checked>
                <div>
                    <strong>Semua Guru & PTK Aktif</strong>
                    <span>Username & password default memakai NIP / NIK (atau <code>GuruClaver123</code>).</span>
                </div>
            </label>

            <label class="gm-option">
                <input type="radio" name="target" value="siswa">
                <div>
                    <strong>Semua Peserta Didik (Siswa) Aktif</strong>
                    <span>Username & password default memakai NISN / NIS masing-masing siswa.</span>
                </div>
            </label>

            <div class="gm-footer">
                <button type="button" class="gm-btn-cancel" id="btnCancelGenerateMassal">Batal</button>
                <button type="submit" class="gm-btn-submit" id="btnSubmitGenerateMassal">
                    <i class="fa-solid fa-bolt"></i>
                    <span>Mulai Generate</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .gm-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(3px);
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.2s ease, visibility 0.2s ease;
    }
    .gm-backdrop.show {
        opacity: 1;
        visibility: visible;
    }
    .gm-dialog {
        background: #ffffff;
        border-radius: 16px;
        max-width: 460px;
        width: 100%;
        padding: 22px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.18);
        transform: translateY(14px) scale(0.97);
        transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .gm-backdrop.show .gm-dialog {
        transform: translateY(0) scale(1);
    }
    .gm-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }
    .gm-header h3 {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: #0F172A;
    }
    .gm-close {
        border: none;
        background: #F1F5F9;
        width: 30px;
        height: 30px;
        border-radius: 8px;
        font-size: 18px;
        color: #64748B;
        cursor: pointer;
    }
    .gm-desc {
        font-size: 13px;
        color: #475569;
        line-height: 1.5;
        margin-bottom: 14px;
    }
    .gm-option {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px;
        border: 1.5px solid #E2E8F0;
        border-radius: 12px;
        margin-bottom: 10px;
        cursor: pointer;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .gm-option.active {
        border-color: #0F766E;
        background: #F0FDFA;
    }
    .gm-option input { margin-top: 3px; accent-color: #0F766E; }
    .gm-option strong { display: block; font-size: 13.5px; color: #0F172A; }
    .gm-option span { font-size: 12px; color: #64748B; }
    .gm-footer {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 16px;
    }
    .gm-btn-cancel {
        padding: 9px 16px;
        border-radius: 10px;
        border: 1px solid #CBD5E1;
        background: #fff;
        color: #334155;
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
    }
    .gm-btn-submit {
        padding: 9px 18px;
        border-radius: 10px;
        border: none;
        background: #0F766E;
        color: #fff;
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .gm-btn-submit:disabled {
        opacity: 0.7;
        cursor: not-allowed;
    }

    @media (max-width: 1024px) {
        .users-workspace {
            grid-template-columns: 1fr !important;
        }
        .users-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
    }
    @media (max-width: 640px) {
        .users-kpi-grid {
            grid-template-columns: 1fr !important;
        }
        .users-toolbar, .toolbar-left, .toolbar-right {
            flex-direction: column !important;
            align-items: stretch !important;
            width: 100%;
        }
        .user-search-box, .btn-generate-massal, .btn-add-user {
            width: 100% !important;
            justify-content: center;
        }
        .role-filter-pills {
            overflow-x: auto;
            padding-bottom: 4px;
        }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. LIVE SEARCH DEBOUNCE
    const searchInput = document.querySelector('.user-search-box input[name="search"]');
    if (searchInput && searchInput.form) {
        let searchTimer;
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                searchInput.form.submit();
            }, 450);
        });
    }

    // 2. MODAL GENERATE MASSAL
    const modal = document.getElementById('modalGenerateMassal');
    const btnOpen = document.getElementById('btnOpenGenerateMassal');
    const btnClose = document.getElementById('btnCloseGenerateMassal');
    const btnCancel = document.getElementById('btnCancelGenerateMassal');
    const formGenerate = document.getElementById('formGenerateMassal');
    const btnSubmit = document.getElementById('btnSubmitGenerateMassal');

    function openModal() {
        if (!modal) return;
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
    }

    btnOpen?.addEventListener('click', openModal);
    btnClose?.addEventListener('click', closeModal);
    btnCancel?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal?.classList.contains('show')) closeModal();
    });

    document.querySelectorAll('.gm-option input[type="radio"]').forEach(radio => {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.gm-option').forEach(opt => opt.classList.remove('active'));
            this.closest('.gm-option')?.classList.add('active');
        });
    });

    formGenerate?.addEventListener('submit', function () {
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Memproses Akun...</span>';
        }
    });

    // 3. INSPECTOR PANEL DINAMIS
    const rows = document.querySelectorAll('.user-row');
    const inspectorCard = document.querySelector('.user-inspector-card');
    const inspAvatar = document.getElementById('inspAvatar');
    const inspName = document.getElementById('inspName');
    const inspMeta = document.getElementById('inspMeta');
    const inspSecurityPill = document.getElementById('inspSecurityPill');
    const inspDeviceList = document.getElementById('inspDeviceList');
    const inspGantiSandi = document.getElementById('inspGantiSandi');
    const inspStatusAkses = document.getElementById('inspStatusAkses');
    const inspJumlahSesi = document.getElementById('inspJumlahSesi');
    const inspResetForm = document.getElementById('inspResetForm');
    const inspToggleForm = document.getElementById('inspToggleForm');
    const inspToggleBtn = document.getElementById('inspToggleBtn');
    const csrfToken = '{{ csrf_token() }}';

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    rows.forEach(row => {
        row.addEventListener('click', function (e) {
            if (e.target.closest('button, a, input, label, form')) return;

            rows.forEach(r => r.classList.remove('selected'));
            this.classList.add('selected');

            const isAktif = this.dataset.aktif === '1';
            let sessions = [];
            try {
                sessions = JSON.parse(this.dataset.sessions || '[]');
            } catch (err) {
                sessions = [];
            }

            if (inspAvatar) inspAvatar.textContent = this.dataset.inisial || 'US';
            if (inspName) inspName.textContent = this.dataset.name || '-';
            if (inspMeta) inspMeta.textContent = `@${this.dataset.username} • ID #${this.dataset.code}`;
            if (inspSecurityPill) inspSecurityPill.textContent = isAktif ? 'Akun Aktif • Terverifikasi' : 'Akun Nonaktif';
            if (inspGantiSandi) inspGantiSandi.textContent = this.dataset.gantiSandi || '-';
            if (inspStatusAkses) inspStatusAkses.textContent = isAktif ? 'Diizinkan' : 'Diblokir';
            if (inspJumlahSesi) inspJumlahSesi.textContent = `${sessions.length} Perangkat`;

            if (inspDeviceList) {
                if (sessions.length === 0) {
                    inspDeviceList.innerHTML = `
                        <div class="device-box">
                            <div>
                                <strong>Tidak ada sesi perangkat aktif</strong>
                                <span>Akun ini belum login atau seluruh sesi telah keluar.</span>
                            </div>
                        </div>
                    `;
                } else {
                    inspDeviceList.innerHTML = sessions.map(sess => {
                        const statusText = sess.is_current
                            ? `Sesi Aktif Sekarang • IP ${escapeHtml(sess.ip)}`
                            : `Terakhir aktif: ${escapeHtml(sess.last)} • IP ${escapeHtml(sess.ip)}`;

                        const kickButton = sess.is_current ? '' : `
                            <form method="POST" action="${escapeHtml(sess.kick_url)}" style="margin:0;">
                                <input type="hidden" name="_token" value="${csrfToken}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn-kick" onclick="return confirm('Keluarkan sesi perangkat ini?')">
                                    Keluarkan
                                </button>
                            </form>
                        `;

                        return `
                            <div class="device-box ${sess.is_current ? 'active' : ''}">
                                <div>
                                    <strong>${escapeHtml(sess.device)}</strong>
                                    <span>${statusText}</span>
                                </div>
                                ${kickButton}
                            </div>
                        `;
                    }).join('');
                }
            }

            if (inspResetForm) inspResetForm.action = this.dataset.resetUrl;
            if (inspToggleForm) inspToggleForm.action = this.dataset.toggleUrl;

            if (inspToggleBtn) {
                inspToggleBtn.textContent = isAktif
                    ? 'Nonaktifkan Sementara Akun'
                    : 'Aktifkan Kembali Akun';
            }

            if (window.innerWidth <= 1024 && inspectorCard) {
                inspectorCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });
});
</script>
@endpush