@extends('layouts.admin-claver')

@section('title', 'Tambah Role & Hak Akses Baru')
@section('page_title', 'Tambah Role & Hak Akses Baru')
@section('page_subtitle', 'Administrasi / Role & Hak Akses / Tambah Role Baru')

@section('content')
<form method="POST" action="{{ route('adminclaver.hak_akses.store_role') }}" id="formCreateRole" class="create-rbac-page">
    @csrf

    {{-- TOP ACTION BAR --}}
    <div class="rbac-topbar">
        <a href="{{ route('adminclaver.hak_akses.index') }}" class="btn-back-pill">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali</span>
        </a>

        <div class="topbar-right">
            <button type="button" class="btn-reset-form" id="btnResetForm">Reset Form</button>
            <button type="submit" class="btn-primary-teal">Simpan Role Baru</button>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert-danger-box">
            <strong>Periksa kembali isian form:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- WORKSPACE 2 KOLOM --}}
    <div class="rbac-create-grid">

        {{-- ==================== KOLOM KIRI: IDENTITAS & PROFIL ROLE ==================== --}}
        <div class="rbac-card">
            <div class="card-heading">
                <h3>1. Identitas & Profil Role</h3>
                <p>Tentukan nama jabatan, kode, dan warna label</p>
            </div>

            {{-- Nama Role --}}
            <div class="fg">
                <label for="display_name">Nama Role / Peran <span class="req">*</span></label>
                <input type="text"
                       id="display_name"
                       name="display_name"
                       value="{{ old('display_name') }}"
                       placeholder="Contoh: Waka Kurikulum"
                       required
                       autocomplete="off">
            </div>

            {{-- Kode Role (Otomatis) --}}
            <div class="fg">
                <label for="role_code_preview">Kode Role (Otomatis)</label>
                <input type="text"
                       id="role_code_preview"
                       value="ROLE_BARU"
                       readonly
                       class="input-readonly">
            </div>

            {{-- Deskripsi Tugas --}}
            <div class="fg">
                <label for="description">Deskripsi Tugas & Wewenang</label>
                <textarea id="description"
                          name="description"
                          rows="3"
                          placeholder="Mengelola pembagian rombongan belajar, jadwal mata pelajaran, kalender akademik, serta validasi data guru pengampu.">{{ old('description') }}</textarea>
            </div>

            {{-- Warna Badge Identitas --}}
            <div class="fg">
                <label>Warna Badge Identitas</label>
                <input type="hidden" name="theme" id="selectedThemeInput" value="teal">
                <div class="color-swatches" id="colorSwatches">
                    @php
                        $swatches = [
                            'teal'   => '#0F766E',
                            'blue'   => '#2563EB',
                            'purple' => '#7C3AED',
                            'amber'  => '#D97706',
                            'pink'   => '#DB2777',
                            'slate'  => '#475569',
                        ];
                    @endphp
                    @foreach($swatches as $key => $hex)
                        <button type="button"
                                class="swatch-btn {{ $key === 'teal' ? 'active' : '' }}"
                                data-theme="{{ $key }}"
                                data-color="{{ $hex }}"
                                style="background-color: {{ $hex }};"
                                title="{{ ucfirst($key) }}">
                            <i class="fa-solid fa-check"></i>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Salin Template Izin Dasar --}}
            <div class="fg">
                <label for="templateSelector">Salin Template Izin Dasar (Opsional)</label>
                <select id="templateSelector" class="form-select-custom">
                    <option value="custom">-- Pilih Template / Kosongkan --</option>
                    <option value="readonly">Hanya Lihat (Read-Only Semua Modul)</option>
                    <option value="guru">Guru & Wali Kelas (Akses Akademik & Siswa)</option>
                    <option value="operator">Operator Tata Usaha (Kelola Siswa, Guru & Kelas)</option>
                    <option value="full">Super Admin (Akses Penuh Semua Modul)</option>
                </select>
            </div>

            {{-- Pratinjau Kartu Role --}}
            <div class="fg">
                <label class="preview-label">PRATINJAU KARTU ROLE</label>
                <div class="role-preview-box" id="rolePreviewBox">
                    <div class="rp-icon" id="rpIcon">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <div class="rp-info">
                        <strong id="rpTitle">Nama Role Baru</strong>
                        <span>0 Pengguna • Role Kustom</span>
                        <span class="rp-badge" id="rpBadge">Akses Terkonfigurasi</span>
                    </div>
                </div>
            </div>

            {{-- Status Role Aktif --}}
            <div class="status-toggle-row">
                <div>
                    <strong>Status Role Aktif</strong>
                    <span>Dapat langsung dipilih pada Manajemen User</span>
                </div>
                <label class="switch-teal">
                    <input type="checkbox" name="is_active" value="1" checked>
                    <span class="slider"></span>
                </label>
            </div>

            {{-- Catatan Keamanan RBAC --}}
            <div class="security-note-box">
                <strong>Catatan Keamanan RBAC</strong>
                <p>Pastikan izin Hapus (Delete) hanya diberikan pada peran yang memiliki otoritas penuh.</p>
            </div>
        </div>

        {{-- ==================== KOLOM KANAN: MATRIKS HAK AKSES MODUL ==================== --}}
        <div class="rbac-card">
            <div class="matrix-top-head">
                <div>
                    <h3>2. Matriks Hak Akses Modul</h3>
                    <p>Centang aksi yang diizinkan pada setiap fitur sistem untuk peran <strong class="text-teal" id="matrixRoleName">Role Baru</strong></p>
                </div>

                <button type="button" class="btn-select-all-pill" id="btnSelectAll">
                    Pilih Semua Izin
                </button>
            </div>

            <div class="table-responsive">
                <table class="create-matrix-table">
                    <thead>
                        <tr>
                            <th>MODUL SISTEM</th>
                            <th class="text-center">LIHAT</th>
                            <th class="text-center">TAMBAH</th>
                            <th class="text-center">UBAH</th>
                            <th class="text-center">HAPUS</th>
                            <th class="text-center">EXPORT</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($modules as $mod)
                            <tr>
                                <td>
                                    <div class="m-title">{{ $mod['nama'] }}</div>
                                    <div class="m-desc">{{ $mod['desc'] }}</div>
                                </td>

                                @foreach(['read', 'create', 'update', 'delete', 'export'] as $action)
                                    @php
                                        $isAllowed = $mod['allowed'][$action] !== null;
                                    @endphp
                                    <td class="text-center">
                                        @if(!$isAllowed)
                                            <span class="na-dash">—</span>
                                        @else
                                            <label class="cb-wrap">
                                                <input type="checkbox"
                                                       class="perm-checkbox"
                                                       name="permissions[{{ $mod['key'] }}][{{ $action }}]"
                                                       value="1"
                                                       data-module="{{ $mod['key'] }}"
                                                       data-action="{{ $action }}"
                                                       {{ $action === 'read' ? 'checked' : '' }}>
                                                <span class="cb-box">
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

            {{-- Ringkasan Hak Akses Dipilih --}}
            <div class="summary-banner" id="summaryBanner">
                <strong id="summaryCount">Ringkasan Hak Akses Dipilih: 7 dari 32 Izin Modul</strong>
                <p id="summaryDesc">Role ini memiliki akses lihat dasar pada modul sistem yang dicentang.</p>
            </div>

            {{-- Footer Buttons --}}
            <div class="matrix-bottom-actions">
                <a href="{{ route('adminclaver.hak_akses.index') }}" class="btn-cancel-outline">Batal</a>
                <button type="submit" class="btn-primary-teal">Simpan Role Baru</button>
            </div>
        </div>

    </div>
</form>
@endsection

@push('styles')
<style>
    .create-rbac-page {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }
    .rbac-topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }
    .topbar-right {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .btn-back-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        background: #ffffff;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        color: #1E293B;
        font-size: 13.5px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-back-pill:hover {
        background: #F8FAFC;
        border-color: #CBD5E1;
    }
    .btn-reset-form, .btn-cancel-outline {
        padding: 9px 18px;
        background: #ffffff;
        border: 1px solid #CBD5E1;
        border-radius: 10px;
        color: #334155;
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .btn-primary-teal {
        padding: 9px 20px;
        background: #0F766E;
        border: none;
        border-radius: 10px;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .btn-primary-teal:hover {
        background: #115E59;
    }
    .alert-danger-box {
        background: #FEF2F2;
        border: 1px solid #FECACA;
        color: #991B1B;
        padding: 12px 16px;
        border-radius: 12px;
        font-size: 13px;
    }
    .alert-danger-box ul {
        margin: 6px 0 0 18px;
        padding: 0;
    }

    /* Grid 2 Kolom */
    .rbac-create-grid {
        display: grid;
        grid-template-columns: 380px minmax(0, 1fr);
        gap: 20px;
        align-items: start;
    }
    .rbac-card {
        background: #ffffff;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .card-heading h3, .matrix-top-head h3 {
        margin: 0 0 4px;
        font-size: 16px;
        font-weight: 700;
        color: #0F172A;
    }
    .card-heading p, .matrix-top-head p {
        margin: 0 0 18px;
        font-size: 13px;
        color: #64748B;
    }

    /* Form Controls Kiri */
    .fg {
        margin-bottom: 15px;
    }
    .fg label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 6px;
    }
    .fg .req { color: #DC2626; }
    .fg input[type="text"],
    .fg textarea,
    .form-select-custom {
        width: 100%;
        padding: 10px 13px;
        border: 1.5px solid #CBD5E1;
        border-radius: 10px;
        font-size: 13.5px;
        color: #0F172A;
        background: #ffffff;
        transition: border-color 0.15s ease;
    }
    .fg input[type="text"]:focus,
    .fg textarea:focus,
    .form-select-custom:focus {
        outline: none;
        border-color: #0F766E;
    }
    .input-readonly {
        background: #F1F5F9 !important;
        color: #475569 !important;
        font-weight: 700;
        letter-spacing: 0.4px;
    }

    /* Swatches */
    .color-swatches {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .swatch-btn {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: 2px solid transparent;
        color: #ffffff;
        font-size: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform 0.15s ease;
    }
    .swatch-btn i { opacity: 0; }
    .swatch-btn.active {
        transform: scale(1.12);
        box-shadow: 0 0 0 2px #fff, 0 0 0 4px #0F766E;
    }
    .swatch-btn.active i { opacity: 1; }

    /* Preview Box */
    .preview-label {
        font-size: 11px !important;
        letter-spacing: 0.6px;
        color: #64748B !important;
    }
    .role-preview-box {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px;
        border-radius: 12px;
        border: 1.5px solid #0F766E;
        background: #F0FDFA;
    }
    .rp-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: #0F766E;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }
    .rp-info strong {
        display: block;
        font-size: 14px;
        color: #0F172A;
    }
    .rp-info span {
        display: block;
        font-size: 12px;
        color: #0F766E;
        margin-top: 1px;
    }
    .rp-badge {
        display: inline-block !important;
        margin-top: 6px !important;
        padding: 3px 9px;
        border-radius: 6px;
        background: #0F766E;
        color: #ffffff !important;
        font-size: 11px !important;
        font-weight: 600;
    }

    /* Toggle Switch */
    .status-toggle-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-top: 1px solid #F1F5F9;
        margin-top: 6px;
    }
    .status-toggle-row strong {
        display: block;
        font-size: 13px;
        color: #0F172A;
    }
    .status-toggle-row span {
        font-size: 11.5px;
        color: #64748B;
    }
    .switch-teal {
        position: relative;
        display: inline-block;
        width: 42px;
        height: 24px;
    }
    .switch-teal input { opacity: 0; width: 0; height: 0; }
    .switch-teal .slider {
        position: absolute;
        cursor: pointer;
        inset: 0;
        background-color: #CBD5E1;
        border-radius: 999px;
        transition: .2s;
    }
    .switch-teal .slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        border-radius: 50%;
        transition: .2s;
    }
    .switch-teal input:checked + .slider { background-color: #0F766E; }
    .switch-teal input:checked + .slider:before { transform: translateX(18px); }

    /* Security Note */
    .security-note-box {
        margin-top: 10px;
        padding: 12px 14px;
        border-radius: 10px;
        background: #FFFBEB;
        border: 1px solid #FDE68A;
    }
    .security-note-box strong {
        display: block;
        font-size: 12.5px;
        color: #B45309;
        margin-bottom: 3px;
    }
    .security-note-box p {
        margin: 0;
        font-size: 12px;
        color: #92400E;
        line-height: 1.45;
    }

    /* Matriks Kanan */
    .matrix-top-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        flex-wrap: wrap;
    }
    .btn-select-all-pill {
        padding: 7px 14px;
        border-radius: 8px;
        border: 1px solid #99F6E4;
        background: #F0FDFA;
        color: #0F766E;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
    }
    .create-matrix-table {
        width: 100%;
        border-collapse: collapse;
    }
    .create-matrix-table th {
        padding: 11px 12px;
        background: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
        font-size: 11.5px;
        font-weight: 700;
        color: #64748B;
        letter-spacing: 0.4px;
        text-align: left;
    }
    .create-matrix-table th.text-center,
    .create-matrix-table td.text-center {
        text-align: center;
    }
    .create-matrix-table td {
        padding: 14px 12px;
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }
    .m-title {
        font-size: 13.5px;
        font-weight: 700;
        color: #0F172A;
    }
    .m-desc {
        font-size: 12px;
        color: #64748B;
        margin-top: 2px;
    }
    .na-dash {
        color: #CBD5E1;
        font-weight: 600;
    }

    /* Custom Checkbox */
    .cb-wrap {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .cb-wrap input {
        display: none;
    }
    .cb-box {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        border: 1.5px solid #CBD5E1;
        background: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 11px;
        transition: all 0.15s ease;
    }
    .cb-wrap input:checked + .cb-box {
        background: #0F766E;
        border-color: #0F766E;
    }

    /* Summary Banner */
    .summary-banner {
        margin-top: 18px;
        padding: 14px 16px;
        border-radius: 12px;
        background: #F0FDFA;
        border: 1px solid #CCFBF1;
    }
    .summary-banner strong {
        display: block;
        font-size: 13px;
        color: #0F766E;
    }
    .summary-banner p {
        margin: 4px 0 0;
        font-size: 12px;
        color: #115E59;
    }

    .matrix-bottom-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 18px;
    }

    @media (max-width: 1024px) {
        .rbac-create-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const nameInput     = document.getElementById('display_name');
    const codePreview   = document.getElementById('role_code_preview');
    const rpTitle       = document.getElementById('rpTitle');
    const matrixRole    = document.getElementById('matrixRoleName');
    const checkboxes    = document.querySelectorAll('.perm-checkbox');
    const summaryCount  = document.getElementById('summaryCount');
    const summaryDesc   = document.getElementById('summaryDesc');
    const totalPossible = checkboxes.length;

    // 1. Live Update Nama & Kode Role
    nameInput?.addEventListener('input', function () {
        const val  = this.value.trim();
        const slug = val
            .toUpperCase()
            .replace(/[^A-Z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '');

        codePreview.value      = slug ? `ROLE_${slug}` : 'ROLE_BARU';
        rpTitle.textContent    = val || 'Nama Role Baru';
        matrixRole.textContent = val || 'Role Baru';
    });

    // 2. Warna Badge Swatches + Live Preview
    const swatches     = document.querySelectorAll('.swatch-btn');
    const themeInput   = document.getElementById('selectedThemeInput');
    const previewBox   = document.getElementById('rolePreviewBox');
    const rpIcon       = document.getElementById('rpIcon');
    const rpBadge      = document.getElementById('rpBadge');

    swatches.forEach(btn => {
        btn.addEventListener('click', function () {
            swatches.forEach(s => s.classList.remove('active'));
            this.classList.add('active');

            const theme = this.dataset.theme;
            const color = this.dataset.color;

            themeInput.value = theme;
            previewBox.style.borderColor = color;
            rpIcon.style.backgroundColor = color;
            rpBadge.style.backgroundColor = color;
        });
    });

    // 3. Hitung Ringkasan Izin Real-Time
    function updateSummary() {
        const checked = Array.from(checkboxes).filter(cb => cb.checked);
        summaryCount.textContent = `Ringkasan Hak Akses Dipilih: ${checked.length} dari ${totalPossible} Izin Modul`;

        if (checked.length === 0) {
            summaryDesc.textContent = 'Belum ada izin modul yang dicentang untuk role ini.';
        } else if (checked.length === totalPossible) {
            summaryDesc.textContent = 'Role ini memiliki akses penuh (Super Admin) pada seluruh modul sistem.';
        } else {
            summaryDesc.textContent = 'Role ini memiliki akses kustom sesuai modul dan aksi yang dicentang di atas.';
        }
    }

    checkboxes.forEach(cb => cb.addEventListener('change', updateSummary));
    updateSummary();

    // 4. Tombol Pilih Semua Izin
    let allSelected = false;
    const btnSelectAll = document.getElementById('btnSelectAll');
    btnSelectAll?.addEventListener('click', function () {
        allSelected = !allSelected;
        checkboxes.forEach(cb => cb.checked = allSelected);
        this.textContent = allSelected ? 'Hapus Semua Centang' : 'Pilih Semua Izin';
        updateSummary();
    });

    // 5. Template Izin Dasar
    document.getElementById('templateSelector')?.addEventListener('change', function () {
        const tpl = this.value;
        checkboxes.forEach(cb => {
            const mod = cb.dataset.module;
            const act = cb.dataset.action;

            if (tpl === 'full') {
                cb.checked = true;
            } else if (tpl === 'readonly') {
                cb.checked = (act === 'read');
            } else if (tpl === 'guru') {
                cb.checked = ['dashboard', 'siswa', 'gtk', 'kelas', 'tahun_ajaran'].includes(mod)
                    && ['read', 'update', 'export'].includes(act);
                if (mod === 'kelas' && act === 'create') cb.checked = true;
            } else if (tpl === 'operator') {
                cb.checked = ['dashboard', 'siswa', 'gtk', 'kelas', 'tahun_ajaran'].includes(mod)
                    && act !== 'delete';
            } else {
                cb.checked = (act === 'read');
            }
        });
        updateSummary();
    });

    // 6. Reset Form
    document.getElementById('btnResetForm')?.addEventListener('click', function () {
        document.getElementById('formCreateRole')?.reset();
        codePreview.value      = 'ROLE_BARU';
        rpTitle.textContent    = 'Nama Role Baru';
        matrixRole.textContent = 'Role Baru';
        swatches[0]?.click();
        updateSummary();
    });
});
</script>
@endpush