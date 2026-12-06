@extends('layouts.admin-claver')

@section('title', 'Pengaturan Sistem & Identitas Sekolah')
@section('page_title', 'Pengaturan Sistem & Identitas Sekolah')
@section('page_subtitle', 'Konfigurasi profil instansi, keamanan autentikasi, integrasi Dapodik, dan pencadangan database')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/pengaturan/pengaturan_index.css') }}">
@endpush

@section('content')
<div class="settings-page">

    {{-- NOTIFIKASI SUKSES --}}
    @if(session('success'))
        <div style="background:#F0FDFA; border:1px solid #99F6E4; color:#0F766E; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- NOTIFIKASI ERROR --}}
    @if(session('error'))
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- ERROR VALIDASI --}}
    @if($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px;">
            <strong>Gagal menyimpan pengaturan:</strong>
            <ul style="margin:6px 0 0 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('adminclaver.pengaturan.update') }}"
          enctype="multipart/form-data"
          id="settingsMainForm">
        @csrf
        @method('PUT')

        {{-- ==================== 1. TOP TABS BAR ==================== --}}
        <section class="settings-tabs-bar anim-fade-up" style="--delay: 0.04s;">
            <div class="tabs-list" role="tablist">
                <button type="button" class="stab-btn active" data-tab="tab-identitas">Identitas Sekolah</button>
                <button type="button" class="stab-btn" data-tab="tab-keamanan">Keamanan & Login</button>
                <button type="button" class="stab-btn" data-tab="tab-smtp">Notifikasi & SMTP</button>
                <button type="button" class="stab-btn" data-tab="tab-dapodik">Integrasi Dapodik</button>
                <button type="button" class="stab-btn" data-tab="tab-backup">Backup & Pemulihan</button>
            </div>

            <button type="submit" class="btn-save-settings">
                Simpan Pengaturan
            </button>
        </section>

        {{-- ==================== 2. WORKSPACE 2 KOLOM ==================== --}}
        <div class="settings-workspace">

            {{-- KOLOM KIRI: KONTEN TAB PENGATURAN --}}
            <div class="settings-left-column anim-fade-up" style="--delay: 0.10s;">

                {{-- TAB 1: IDENTITAS SEKOLAH (AKTIF DEFAULT) --}}
                <div class="settings-card tab-pane active" id="tab-identitas">
                    <div class="scard-head">
                        <h2>Profil & Legalitas Satuan Pendidikan</h2>
                        <p>Data ini ditampilkan pada kop surat resmi, kartu pelajar, dan halaman cetak rapor</p>
                    </div>

                    {{-- BOX LOGO RESMI INSTANSI --}}
                    <div class="logo-upload-box">
                        <div class="logo-left">
                            <div class="logo-preview-square" id="logoPreviewBox">
                                @if(!empty($settings['logo_url']))
                                    <img src="{{ $settings['logo_url'] }}" alt="Logo Sekolah">
                                @else
                                    <i class="fa-solid fa-school"></i>
                                @endif
                            </div>
                            <div>
                                <h4>Logo Resmi Instansi & Stempel Digital</h4>
                                <p>Format PNG transparan atau SVG • Maksimal 2 MB (512 × 512 px)</p>
                            </div>
                        </div>

                        <label for="logoInput" class="btn-change-logo">
                            Ganti Logo
                        </label>
                        <input type="file" id="logoInput" name="logo" accept="image/png,image/jpeg,image/svg+xml,image/webp" hidden>
                    </div>

                    {{-- GRID FORM INPUT --}}
                    <div class="form-grid-2-wide">
                        <div class="sform-group">
                            <label>Nama Satuan Pendidikan</label>
                            <input type="text" name="nama_sekolah" value="{{ old('nama_sekolah', $settings['nama_sekolah'] ?? '') }}" required>
                        </div>

                        <div class="sform-group">
                            <label>NPSN Resmi</label>
                            <input type="text" name="npsn" value="{{ old('npsn', $settings['npsn'] ?? '') }}" required>
                        </div>
                    </div>

                    <div class="form-grid-3">
                        <div class="sform-group">
                            <label>Jenjang Pendidikan</label>
                            <input type="text" name="jenjang" value="{{ old('jenjang', $settings['jenjang'] ?? '') }}">
                        </div>

                        <div class="sform-group">
                            <label>Status Sekolah</label>
                            <input type="text" name="status_sekolah" value="{{ old('status_sekolah', $settings['status_sekolah'] ?? '') }}">
                        </div>

                        <div class="sform-group">
                            <label>Akreditasi BAN-S/M</label>
                            <input type="text"
                                   name="akreditasi"
                                   class="input-highlight-teal"
                                   value="{{ old('akreditasi', $settings['akreditasi'] ?? '') }}">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="sform-group">
                            <label>Nama Kepala Sekolah</label>
                            <input type="text" name="kepala_sekolah" value="{{ old('kepala_sekolah', $settings['kepala_sekolah'] ?? '') }}">
                        </div>

                        <div class="sform-group">
                            <label>NIP Kepala Sekolah</label>
                            <input type="text" name="nip_kepsek" value="{{ old('nip_kepsek', $settings['nip_kepsek'] ?? '') }}">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="sform-group">
                            <label>Email Resmi Instansi</label>
                            <input type="email" name="email_instansi" value="{{ old('email_instansi', $settings['email_instansi'] ?? '') }}">
                        </div>

                        <div class="sform-group">
                            <label>Telepon & Website</label>
                            <input type="text" name="telepon_website" value="{{ old('telepon_website', $settings['telepon_website'] ?? '') }}">
                        </div>
                    </div>

                    <div class="sform-group full">
                        <label>Alamat Lengkap Sekolah</label>
                        <div class="address-box">
                            <input type="text" name="alamat_lengkap" value="{{ old('alamat_lengkap', $settings['alamat_lengkap'] ?? '') }}">
                            <small>{{ $settings['koordinat_gps'] ?? '' }}</small>
                        </div>
                    </div>

                    {{-- PREFERENSI OPERASIONAL PORTAL --}}
                    <div class="portal-prefs">
                        <h3>Preferensi Operasional Portal</h3>

                        <div class="pref-row">
                            <div>
                                <strong>Sinkronisasi Otomatis Dapodik Kemendikdasmen</strong>
                                <p>Perbarui data NISN, rombel, dan PTK setiap pukul 02:00 WIB</p>
                            </div>
                            <label class="s-switch">
                                <input type="checkbox" name="auto_sync_dapodik" value="1" {{ !empty($settings['auto_sync_dapodik']) ? 'checked' : '' }}>
                                <span class="s-slider"></span>
                            </label>
                        </div>

                        <div class="pref-row">
                            <div>
                                <strong>Notifikasi WhatsApp Gateway Orang Tua</strong>
                                <p>Kirim peringatan otomatis jika siswa tercatat alpa atau terlambat</p>
                            </div>
                            <label class="s-switch">
                                <input type="checkbox" name="wa_gateway_ortu" value="1" {{ !empty($settings['wa_gateway_ortu']) ? 'checked' : '' }}>
                                <span class="s-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: KEAMANAN & LOGIN --}}
                <div class="settings-card tab-pane" id="tab-keamanan">
                    <div class="scard-head">
                        <h2>Kebijakan Keamanan & Autentikasi Login</h2>
                        <p>Atur batas sesi login, autentikasi dua langkah (2FA), dan proteksi brute-force</p>
                    </div>

                    <div class="form-grid-2">
                        <div class="sform-group">
                            <label>Batas Waktu Sesi Idle (Menit)</label>
                            <input type="number" name="durasi_sesi" value="{{ old('durasi_sesi', $settings['durasi_sesi'] ?? '120') }}">
                        </div>

                        <div class="sform-group">
                            <label>Maksimal Percobaan Login Gagal</label>
                            <input type="text" value="3 Kali (Kunci Otomatis 15 Menit)" readonly>
                        </div>
                    </div>

                    <div class="portal-prefs">
                        <h3>Opsi Keamanan Lanjutan</h3>
                        <div class="pref-row">
                            <div>
                                <strong>Wajibkan Autentikasi 2 Langkah (2FA OTP) untuk Super Admin</strong>
                                <p>Kirim kode verifikasi ke email instansi saat login dari perangkat baru</p>
                            </div>
                            <label class="s-switch">
                                <input type="checkbox" name="wajib_2fa_admin" value="1" {{ !empty($settings['wajib_2fa_admin']) ? 'checked' : '' }}>
                                <span class="s-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- TAB 3: NOTIFIKASI & SMTP --}}
                <div class="settings-card tab-pane" id="tab-smtp">
                    <div class="scard-head">
                        <h2>Konfigurasi Server Email (SMTP) & Gateway</h2>
                        <p>Pengaturan pengiriman email reset kata sandi dan notifikasi laporan akademik</p>
                    </div>

                    <div class="form-grid-2">
                        <div class="sform-group">
                            <label>SMTP Host Server</label>
                            <input type="text" name="smtp_host" value="{{ old('smtp_host', $settings['smtp_host'] ?? 'smtp.gmail.com') }}">
                        </div>

                        <div class="sform-group">
                            <label>SMTP Port & Enkripsi</label>
                            <input type="text" name="smtp_port" value="{{ old('smtp_port', $settings['smtp_port'] ?? '587') }}">
                        </div>
                    </div>
                </div>

                {{-- TAB 4: INTEGRASI DAPODIK --}}
                <div class="settings-card tab-pane" id="tab-dapodik">
                    <div class="scard-head">
                        <h2>Koneksi Webservice Dapodik Lokal / Pusat</h2>
                        <p>Konfigurasi endpoint dan kunci akses webservice untuk sinkronisasi data pokok</p>
                    </div>

                    <div class="form-grid-2">
                        <div class="sform-group">
                            <label>Alamat Host Webservice Dapodik</label>
                            <input type="text" name="dapodik_url" value="{{ old('dapodik_url', $settings['dapodik_url'] ?? 'http://localhost:5774') }}">
                        </div>

                        <div class="sform-group">
                            <label>Token Kunci Webservice</label>
                            <input type="text" name="dapodik_token" value="{{ old('dapodik_token', $settings['dapodik_token'] ?? 'claver_dpk_98a76f54c321') }}">
                        </div>
                    </div>
                </div>

                {{-- TAB 5: BACKUP & PEMULIHAN --}}
                <div class="settings-card tab-pane" id="tab-backup">
                    <div class="scard-head">
                        <h2>Jadwal Pencadangan Otomatis & Retensi Arsip</h2>
                        <p>Pengaturan penyimpanan snapshot database harian terenkripsi AES-256</p>
                    </div>

                    <div class="form-grid-2">
                        <div class="sform-group">
                            <label>Jadwal Backup Otomatis</label>
                            <input type="text" value="Setiap Hari • Pukul 07:15 WIB" readonly>
                        </div>

                        <div class="sform-group">
                            <label>Retensi Penyimpanan Arsip</label>
                            <input type="text" value="30 Hari Terakhir (Cloud & Lokal)" readonly>
                        </div>
                    </div>
                </div>

            </div>

            {{-- KOLOM KANAN: STATUS INFRASTRUKTUR & BACKUP --}}
            <aside class="settings-right-column anim-fade-up" style="--delay: 0.16s;">

                {{-- PANEL 1: STATUS INFRASTRUKTUR SISTEM --}}
                <div class="s-side-card">
                    <div class="side-head">
                        <h3>Status Infrastruktur Sistem</h3>
                        <p>Pemantauan layanan Claver v4.2.0</p>
                    </div>

                    <div class="infra-list">
                        <div class="infra-item teal">
                            <div class="infra-left">
                                <span class="idot teal"></span>
                                <div>
                                    <strong>Server Database Utama</strong>
                                    <span>Online • Latensi 14 ms</span>
                                </div>
                            </div>
                            <strong class="infra-val teal">99.9%</strong>
                        </div>

                        <div class="infra-item green">
                            <div class="infra-left">
                                <span class="idot green"></span>
                                <div>
                                    <strong>Koneksi Webservice Dapodik</strong>
                                    <span>Sinkron terakhir: 02:00 WIB</span>
                                </div>
                            </div>
                            <strong class="infra-val green">Terhubung</strong>
                        </div>

                        <div class="infra-item amber">
                            <div class="infra-left">
                                <span class="idot amber"></span>
                                <div>
                                    <strong>Kuota WhatsApp API</strong>
                                    <span>Tersisa 1.420 pesan bulan ini</span>
                                </div>
                            </div>
                            <strong class="infra-val amber">28%</strong>
                        </div>
                    </div>

                    <div class="storage-box">
                        <div class="storage-row">
                            <span>Penyimpanan Cloud & Arsip</span>
                            <strong class="text-teal">36.8%</strong>
                        </div>
                        <small class="storage-sub">Terpakai 18.4 GB dari 50 GB</small>
                        <div class="storage-track">
                            <div class="storage-fill" style="width: 36.8%;"></div>
                        </div>
                        <small class="storage-foot">Mencakup foto siswa, PDF rapor, & backup SQL</small>
                    </div>
                </div>

                {{-- PANEL 2: BACKUP & PEMELIHARAAN --}}
                <div class="s-side-card">
                    <div class="side-head">
                        <h3>Backup & Pemeliharaan</h3>
                        <p>Cadangan terakhir: Hari ini, 07:15 WIB</p>
                    </div>

                    <div class="backup-file-box">
                        <div>
                            <strong>claver_backup_{{ date('Ymd') }}.sql.gz</strong>
                            <span>Ukuran: 428 MB • Enkripsi AES-256</span>
                        </div>
                        <a href="{{ route('adminclaver.logs.export') }}" class="btn-unduh-backup">Unduh</a>
                    </div>

                    <button type="button" onclick="document.getElementById('backupNowForm').submit()" class="btn-backup-now">
                        Cadangkan Database Sekarang
                    </button>

                    <div class="maintenance-box">
                        <h4>Mode Pemeliharaan (Maintenance)</h4>
                        <p>Kunci sementara akses login Guru & Siswa saat proses pembaruan sistem berlangsung.</p>
                        <button type="button" onclick="document.getElementById('maintenanceToggleForm').submit()" class="btn-maintenance">
                            {{ !empty($settings['maintenance_mode']) ? 'Nonaktifkan Mode Pemeliharaan' : 'Aktifkan Mode Pemeliharaan' }}
                        </button>
                    </div>
                </div>

            </aside>

        </div>
    </form>

    {{-- FORM TERPISAH UNTUK AKSI BACKUP & MAINTENANCE --}}
    <form id="backupNowForm" method="POST" action="{{ route('adminclaver.pengaturan.backup') }}" hidden>
        @csrf
    </form>

    <form id="maintenanceToggleForm" method="POST" action="{{ route('adminclaver.pengaturan.maintenance') }}" hidden>
        @csrf
    </form>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Tab Switcher
    const tabBtns = document.querySelectorAll('.stab-btn');
    const tabPanes = document.querySelectorAll('.tab-pane');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            tabBtns.forEach(b => b.classList.remove('active'));
            tabPanes.forEach(p => p.classList.remove('active'));

            this.classList.add('active');
            const target = document.getElementById(this.dataset.tab);
            if (target) target.classList.add('active');
        });
    });

    // Live Preview Logo Instansi
    const logoInput = document.getElementById('logoInput');
    const logoPreviewBox = document.getElementById('logoPreviewBox');

    logoInput?.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function (e) {
            logoPreviewBox.innerHTML = `<img src="${e.target.result}" alt="Preview Logo">`;
        };
        reader.readAsDataURL(file);
    });
});
</script>
@endpush