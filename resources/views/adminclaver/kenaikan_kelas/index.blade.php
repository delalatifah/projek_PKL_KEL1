@extends('layouts.admin-claver')

@section('title', 'Kenaikan Kelas')
@section('breadcrumb', 'Manajemen Data / Kenaikan Kelas')
@section('page_title', 'Kenaikan Kelas')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/gtk/index.css') }}">
@endpush

@section('content')
<div class="gtk-page">
    <div class="gtk-heading">
        <div>
            <span class="gtk-eyebrow">MANAJEMEN AKADEMIK</span>
            <h2>Proses Kenaikan Kelas</h2>
            <p>Pindahkan siswa ke kelas baru secara massal.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="gtk-alert success"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif

    {{-- FORM FILTER KELAS ASAL --}}
    <div class="gtk-filter-card">
        <form action="{{ route('adminclaver.kenaikan_kelas.index') }}" method="GET">
            <div class="gtk-filter-grid">
                <div class="gtk-field">
                    <label>Pilih Kelas Asal</label>
                    <select name="kelas_id" required>
                        <option value="">-- Pilih Kelas Asal --</option>
                        
                        {{-- PERBAIKAN: Langsung loop ke semua kelas --}}
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" @selected(request('kelas_id') == $k->id)>
                                Kelas {{ $k->nama_kelas }} (Tingkat {{ $k->tingkat }}) - TA {{ $k->tahun_ajaran->tahun ?? '-' }}
                            </option>
                        @endforeach
                        
                    </select>
                </div>
            </div>
            <div class="gtk-filter-actions">
                <button type="submit" class="gtk-btn gtk-btn-primary"><i class="fas fa-search"></i> Tampilkan Siswa</button>
            </div>
        </form>
    </div>

    {{-- JIKA KELAS SUDAH DIPILIH --}}
    @if($siswaList->count() > 0)
        <form action="{{ route('adminclaver.kenaikan_kelas.store') }}" method="POST">
            @csrf
            <div class="gtk-table-card">
                <div class="gtk-table-heading">
                    <div>
                        <h5>Daftar Siswa (Kelas Asal)</h5>
                        <p>Pilih siswa yang akan naik kelas, lalu tentukan kelas tujuannya.</p>
                    </div>
                    <div class="gtk-field" style="margin-bottom: 0; min-width: 300px;">
                        <label>Pilih Kelas Tujuan</label>
                        <select name="kelas_tujuan_id" required class="form-control">
                            <option value="">-- Pilih Kelas Tujuan --</option>
                            @foreach($kelasList as $kt)
                                <option value="{{ $kt->id }}">
                                    Kelas {{ $kt->nama_kelas }} (Tingkat {{ $kt->tingkat }}) - TA {{ $kt->tahun_ajaran->tahun ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="gtk-table">
                        <thead>
                            <tr>
                                <th width="50"><input type="checkbox" id="selectAll"></th>
                                <th>NIS</th>
                                <th>Nama Siswa</th>
                                <th>Status Saat Ini</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($siswaList as $rk)
                                <tr>
                                    <td>
                                        <input type="checkbox" name="siswa_ids[]" value="{{ $rk->siswa->id }}" class="checkbox-siswa">
                                    </td>
                                    <td>{{ $rk->siswa->nis ?? '-' }}</td>
                                    <td><strong>{{ $rk->siswa->nama_lengkap }}</strong></td>
                                    <td>{{ $rk->status }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="gtk-form-actions" style="border-top: none; padding-top: 10px;">
                    <button type="submit" class="gtk-btn gtk-btn-primary" onclick="return confirm('Proses kenaikan kelas untuk siswa yang dipilih?')">
                        <i class="fas fa-arrow-up"></i> Proses Kenaikan Kelas
                    </button>
                </div>
            </div>
        </form>
    @elseif(request('kelas_id'))
        <div class="gtk-alert error">
            <i class="fas fa-info-circle"></i> Tidak ada siswa aktif di kelas ini.
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('selectAll')?.addEventListener('change', function(e) {
        document.querySelectorAll('.checkbox-siswa').forEach(cb => {
            cb.checked = e.target.checked;
        });
    });
</script>
@endpush