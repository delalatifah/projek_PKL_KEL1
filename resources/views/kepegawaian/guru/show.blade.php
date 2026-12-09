@extends('layouts.kepegawaian-claver')

@section('title', 'Detail Data Guru')
@section('page_title', 'Detail Data Guru')
@section('page_subtitle', 'Informasi lengkap profil, kepegawaian, SK, kompetensi, dan riwayat PTK')

@section('content')
@php
    $hasVal = function ($val) {
        if ($val === null) return false;
        $str = trim((string) $val);
        return $str !== '' && $str !== '-' && strtolower($str) !== 'null';
    };

    $fmtPair = function ($left, $right, string $sep = ' / ') use ($hasVal) {
        $parts = [];
        if ($hasVal($left)) $parts[] = trim((string) $left);
        if ($hasVal($right)) $parts[] = trim((string) $right);
        return count($parts) ? implode($sep, $parts) : null;
    };

    $ttl = $fmtPair($guru->tempat_lahir ?? null, $guru->tanggal_lahir ?? null, ', ');
    $jabatanMapel = $fmtPair($guru->jabatan ?? null, $guru->mapel ?? null, ' / ');
    $skPair = $fmtPair($guru->sk_cpns ?? null, $guru->sk_pengangkatan ?? null, ' / ');
    $lembagaGaji = $fmtPair($guru->lembaga_pengangkatan ?? null, $guru->sumber_gaji ?? null, ' / ');
    $karpegKaris = $fmtPair($guru->karpeg ?? null, $guru->karis_karsu ?? null, ' / ');
    $kontakPair = $fmtPair($guru->no_hp ?? null, $guru->email ?? null, ' / ');

    $bankStr = $hasVal($guru->bank ?? null) ? trim((string) $guru->bank) : null;
    $rekStr  = $hasVal($guru->nomor_rekening_bank ?? null) ? trim((string) $guru->nomor_rekening_bank) : null;
    $anStr   = $hasVal($guru->rekening_atas_nama ?? null) ? trim((string) $guru->rekening_atas_nama) : null;
    $bankInfo = null;
    if ($bankStr || $rekStr || $anStr) {
        $bankInfo = implode(' / ', array_filter([$bankStr, $rekStr]));
        if ($anStr) {
            $bankInfo = ($bankInfo !== '' ? $bankInfo . ' ' : '') . "({$anStr})";
        }
    }

    $namaPasangan  = $hasVal($guru->nama_suami_istri ?? null) ? trim((string) $guru->nama_suami_istri) : null;
    $kerjaPasangan = $hasVal($guru->pekerjaan_suami_istri ?? null) ? trim((string) $guru->pekerjaan_suami_istri) : null;
    $pasanganInfo  = $namaPasangan ? ($kerjaPasangan ? "{$namaPasangan} ({$kerjaPasangan})" : $namaPasangan) : $kerjaPasangan;

    $alamatParts = [];
    if ($hasVal($guru->alamat ?? null)) $alamatParts[] = trim((string) $guru->alamat);
    $rt = $hasVal($guru->rt ?? null) ? trim((string) $guru->rt) : null;
    $rw = $hasVal($guru->rw ?? null) ? trim((string) $guru->rw) : null;
    if ($rt || $rw) {
        $alamatParts[] = 'RT ' . ($rt ?? '-') . '/RW ' . ($rw ?? '-');
    }
    if ($hasVal($guru->kelurahan ?? null)) $alamatParts[] = trim((string) $guru->kelurahan);
    $kecKode = trim(implode(' ', array_filter([
        $hasVal($guru->kecamatan ?? null) ? trim((string) $guru->kecamatan) : null,
        $hasVal($guru->kode_pos ?? null) ? trim((string) $guru->kode_pos) : null,
    ])));
    if ($kecKode !== '') $alamatParts[] = $kecKode;
    $alamatLengkap = count($alamatParts) ? implode(', ', $alamatParts) : null;
@endphp

<div style="max-width: 960px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; flex-wrap: wrap;">
        <h4 style="margin: 0; font-size: 17px;">{{ $hasVal($guru->nama_lengkap ?? null) ? $guru->nama_lengkap : '-' }}</h4>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('kepegawaian.guru.index') }}"
               style="padding: 8px 14px; border-radius: 10px; border: 1px solid #cbd5e1; color: #334155; text-decoration: none; font-size: 12.5px; font-weight: 600;">
                Kembali
            </a>

            <form method="POST" action="{{ route('kepegawaian.guru.destroy', $guru->id) }}"
                  onsubmit="return confirm('Hapus data guru ini?')">
                @csrf
                @method('DELETE')
                <button type="submit"
                        style="padding: 8px 14px; border-radius: 10px; border: none; background: #dc2626; color: #ffffff; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                    Hapus
                </button>
            </form>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px; font-size: 13px;">
        @if($hasVal($guru->nip ?? null))
            <div><strong>NIP:</strong> {{ $guru->nip }}</div>
        @endif
        @if($hasVal($guru->nuptk ?? null))
            <div><strong>NUPTK:</strong> {{ $guru->nuptk }}</div>
        @endif
        @if($hasVal($guru->nik ?? null))
            <div><strong>NIK:</strong> {{ $guru->nik }}</div>
        @endif
        @if($hasVal($guru->no_kk ?? null))
            <div><strong>No. KK:</strong> {{ $guru->no_kk }}</div>
        @endif
        @if($ttl)
            <div><strong>Tempat, Tanggal Lahir:</strong> {{ $ttl }}</div>
        @endif
        @if($hasVal($guru->nama_ibu_kandung ?? null))
            <div><strong>Nama Ibu Kandung:</strong> {{ $guru->nama_ibu_kandung }}</div>
        @endif
        @if($hasVal($guru->status_kepegawaian ?? null))
            <div><strong>Status Kepegawaian:</strong> {{ $guru->status_kepegawaian }}</div>
        @endif
        @if($hasVal($guru->jenis_ptk ?? null))
            <div><strong>Jenis PTK:</strong> {{ $guru->jenis_ptk }}</div>
        @endif
        @if($jabatanMapel)
            <div><strong>Jabatan / Mapel:</strong> {{ $jabatanMapel }}</div>
        @endif
        @if($hasVal($guru->pangkat_golongan ?? null))
            <div><strong>Pangkat / Golongan:</strong> {{ $guru->pangkat_golongan }}</div>
        @endif
        @if($hasVal($guru->tmt_pns ?? null))
            <div><strong>TMT PNS:</strong> {{ $guru->tmt_pns }}</div>
        @endif
        @if($hasVal($guru->tmt_pengangkatan ?? null))
            <div><strong>TMT Pengangkatan:</strong> {{ $guru->tmt_pengangkatan }}</div>
        @endif
        @if($skPair)
            <div><strong>SK CPNS / Pengangkatan:</strong> {{ $skPair }}</div>
        @endif
        @if($lembagaGaji)
            <div><strong>Lembaga / Sumber Gaji:</strong> {{ $lembagaGaji }}</div>
        @endif
        @if($karpegKaris)
            <div><strong>Karpeg / Karis-Karsu:</strong> {{ $karpegKaris }}</div>
        @endif
        @if($hasVal($guru->nuks ?? null))
            <div><strong>NUKS:</strong> {{ $guru->nuks }}</div>
        @endif
        @if($kontakPair)
            <div><strong>No. HP / Email:</strong> {{ $kontakPair }}</div>
        @endif
        @if($hasVal($guru->npwp ?? null))
            <div><strong>NPWP:</strong> {{ $guru->npwp }}</div>
        @endif
        @if($bankInfo)
            <div><strong>Bank / No. Rekening:</strong> {{ $bankInfo }}</div>
        @endif
        @if($pasanganInfo)
            <div><strong>Pasangan:</strong> {{ $pasanganInfo }}</div>
        @endif
    </div>

    @php
        $riwayatItems = [
            ['label' => 'Alamat Lengkap', 'val' => $alamatLengkap],
            ['label' => 'Riwayat Pendidikan', 'val' => $hasVal($guru->riwayat_pendidikan ?? null) ? $guru->riwayat_pendidikan : null],
            ['label' => 'Diklat', 'val' => $hasVal($guru->diklat ?? null) ? $guru->diklat : null],
            ['label' => 'Penghargaan', 'val' => $hasVal($guru->penghargaan ?? null) ? $guru->penghargaan : null],
            ['label' => 'Beasiswa', 'val' => $hasVal($guru->beasiswa ?? null) ? $guru->beasiswa : null],
            ['label' => 'Tunjangan', 'val' => $hasVal($guru->tunjangan ?? null) ? $guru->tunjangan : null],
        ];
        $adaRiwayat = collect($riwayatItems)->contains(fn ($item) => !empty($item['val']));
    @endphp

    @if($adaRiwayat)
        <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid #e2e8f0; font-size: 13px;">
            @foreach($riwayatItems as $idx => $item)
                @if(!empty($item['val']))
                    <div @if(!$loop->last) style="margin-bottom: 8px;" @endif>
                        <strong>{{ $item['label'] }}:</strong> {{ $item['val'] }}
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>
@endsection