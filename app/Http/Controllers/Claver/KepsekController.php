<?php

namespace App\Http\Controllers\Claver;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KepsekController extends Controller
{
    private function findTable(array $candidates): ?string
    {
        foreach ($candidates as $table) {
            if (Schema::hasTable($table)) {
                return $table;
            }
        }

        return null;
    }

    private function hasRbacPermission(array $moduleKeys, string $action = 'read'): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        $roleSlug = strtolower(trim((string) (
            $user->role->slug ?? $user->role->nama ?? $user->role ?? $user->role_name ?? ''
        )));

        if (in_array($roleSlug, ['admin', 'admin_claver', 'super_admin', 'superadmin'], true)) {
            return true;
        }

        $rbacTable = $this->findTable(['hak_akses', 'role_permissions', 'role_has_permissions', 'permissions']);
        if ($rbacTable) {
            $cols = Schema::getColumnListing($rbacTable);
            $roleCol = collect(['role_id', 'role_key', 'role', 'role_slug'])->first(fn ($c) => in_array($c, $cols, true));
            $modCol  = collect(['module_key', 'modul', 'module', 'permission', 'nama_permission', 'name'])->first(fn ($c) => in_array($c, $cols, true));
            $actCol  = collect(['action', 'aksi', 'ability'])->first(fn ($c) => in_array($c, $cols, true));
            $valCol  = collect(['is_allowed', 'allowed', 'can_access', 'status', 'value'])->first(fn ($c) => in_array($c, $cols, true));

            if ($modCol) {
                $query = DB::table($rbacTable);
                if ($roleCol) {
                    if ($roleCol === 'role_id' && !empty($user->role_id)) {
                        $query->where('role_id', $user->role_id);
                    } elseif ($roleSlug !== '') {
                        $query->whereRaw("LOWER({$roleCol}) = ?", [$roleSlug]);
                    }
                }

                $rows = $query->get();
                if ($rows->isNotEmpty()) {
                    $normalizedMods = array_map(fn ($m) => strtolower(trim($m)), $moduleKeys);
                    $targetAction   = strtolower(trim($action));

                    foreach ($rows as $row) {
                        $rowMod = strtolower(trim((string) ($row->{$modCol} ?? '')));
                        $matched = in_array($rowMod, $normalizedMods, true);

                        if (!$matched) {
                            foreach ($normalizedMods as $nm) {
                                if ($rowMod === $nm . '.' . $targetAction || $rowMod === $nm . '_' . $targetAction) {
                                    $matched = true;
                                    break;
                                }
                            }
                        }

                        if (!$matched) {
                            continue;
                        }

                        if ($actCol) {
                            $rowAct = strtolower(trim((string) ($row->{$actCol} ?? '')));
                            if ($rowAct !== '' && $rowAct !== $targetAction && $rowAct !== '*') {
                                continue;
                            }
                        }

                        if ($valCol) {
                            return in_array($row->{$valCol}, [1, '1', true, 'true', 'allowed', 'izinkan', 'aktif'], true);
                        }

                        return true;
                    }

                    return false;
                }
            }
        }

        return in_array($roleSlug, ['kepsek', 'kepala_sekolah'], true);
    }

    private function authorizeAccess(array $moduleKeys, string $action = 'read'): void
    {
        abort_unless(
            $this->hasRbacPermission($moduleKeys, $action),
            403,
            'Anda tidak memiliki hak akses untuk membuka atau memproses halaman ini.'
        );
    }

    private function loadRowsWithSoftDelete(?string $table, array $orderByCandidates = []): array
    {
        if (!$table) {
            return [collect(), []];
        }

        $cols = Schema::getColumnListing($table);
        $query = DB::table($table);

        if (in_array('deleted_at', $cols, true)) {
            $query->whereNull('deleted_at');
        }

        foreach ($orderByCandidates as $col) {
            if (in_array($col, $cols, true)) {
                $query->orderBy($col);
                break;
            }
        }

        return [$query->get(), $cols];
    }

    private function getActiveTahunAjaran(): array
    {
        $taTable = $this->findTable(['tahun_ajaran', 'tahun_ajarans', 'periode_tugas', 'periodes']);
        $taLabel = '2026/2027';
        $semesterLabel = 'Semester Ganjil';
        $activeTaId = null;

        if ($taTable) {
            $taCols = Schema::getColumnListing($taTable);
            $qTa = DB::table($taTable);
            if (in_array('is_active', $taCols, true)) {
                $qTa->orderByDesc('is_active');
            } elseif (in_array('status', $taCols, true)) {
                $qTa->orderByDesc('status');
            }
            $taRow = $qTa->orderByDesc('id')->first();

            if ($taRow) {
                $activeTaId = $taRow->id ?? null;
                $val = trim((string) ($taRow->tahun_ajaran ?? $taRow->nama ?? $taRow->periode ?? ''));
                if ($val !== '') {
                    $taLabel = preg_replace('/^ta\s*/i', '', $val);
                }
                $semVal = strtolower(trim((string) ($taRow->semester ?? '')));
                if (str_contains($semVal, 'genap') || $semVal === '2') {
                    $semesterLabel = 'Semester Genap';
                }
            }
        }

        return [$taLabel, $semesterLabel, $activeTaId];
    }

    private function resolveTahunAjaranIdByLabel(?string $taLabel, ?int $fallbackId = null): ?int
    {
        $taLabel = trim((string) $taLabel);
        if ($taLabel === '') {
            return $fallbackId;
        }

        $taTable = $this->findTable(['tahun_ajaran', 'tahun_ajarans', 'periode_tugas', 'periodes']);
        if (!$taTable) {
            return $fallbackId;
        }

        $cols = Schema::getColumnListing($taTable);
        $nameCol = collect(['tahun_ajaran', 'nama', 'periode', 'label'])->first(fn ($c) => in_array($c, $cols, true));
        if (!$nameCol) {
            return $fallbackId;
        }

        $normalizedTarget = strtolower(preg_replace('/[^0-9\/]/', '', $taLabel));
        foreach (DB::table($taTable)->get() as $row) {
            $rawVal = trim((string) ($row->{$nameCol} ?? ''));
            if ($rawVal === '') {
                continue;
            }
            if (strcasecmp($rawVal, $taLabel) === 0) {
                return (int) $row->id;
            }
            $normRow = strtolower(preg_replace('/[^0-9\/]/', '', $rawVal));
            if ($normalizedTarget !== '' && $normRow === $normalizedTarget) {
                return (int) $row->id;
            }
        }

        return $fallbackId;
    }

    private function buildSiswaToKelasMap(?int $activeTaId): array
    {
        $riwayatTable = $this->findTable(['riwayat_kelas', 'riwayat_rombels', 'anggota_kelas', 'anggota_rombel']);
        if (!$riwayatTable) {
            return [];
        }

        [$riwayatRows, $riwayatCols] = $this->loadRowsWithSoftDelete($riwayatTable);
        if ($riwayatRows->isEmpty()) {
            return [];
        }

        $rSiswaCol = collect(['siswa_id', 'peserta_didik_id', 'id_siswa'])
            ->first(fn ($c) => in_array($c, $riwayatCols, true));
        $rKelasCol = collect(['kelas_id', 'rombel_id', 'rombongan_belajar_id', 'id_kelas', 'id_rombel'])
            ->first(fn ($c) => in_array($c, $riwayatCols, true));
        $rTaCol    = collect(['tahun_ajaran_id', 'ta_id'])
            ->first(fn ($c) => in_array($c, $riwayatCols, true));

        if (!$rSiswaCol || !$rKelasCol) {
            return [];
        }

        $riwSorted = $riwayatRows;
        if ($rTaCol && !is_null($activeTaId)) {
            $riwSorted = $riwayatRows->sortByDesc(
                fn ($rw) => (int) ($rw->{$rTaCol} ?? 0) === (int) $activeTaId ? 1 : 0
            );
        }

        $map = [];
        foreach ($riwSorted as $rw) {
            $sId = (int) ($rw->{$rSiswaCol} ?? 0);
            $kId = (int) ($rw->{$rKelasCol} ?? 0);
            if ($sId > 0 && $kId > 0 && !isset($map[$sId])) {
                $map[$sId] = $kId;
            }
        }

        return $map;
    }

    private function loadActiveSiswa(): array
    {
        $siswaTable = $this->findTable(['siswa', 'siswas', 'peserta_didiks', 'peserta_didik']);
        if (!$siswaTable) {
            return [collect(), []];
        }

        [$rawSis, $siswaCols] = $this->loadRowsWithSoftDelete($siswaTable);
        $statusCol = collect(['status', 'status_siswa', 'keaktifan'])
            ->first(fn ($c) => in_array($c, $siswaCols, true));

        if (!$statusCol) {
            return [$rawSis->values(), $siswaCols];
        }

        $aktif = $rawSis->filter(function ($r) use ($statusCol) {
            $st = strtolower(trim((string) ($r->{$statusCol} ?? '')));
            if ($st === '') {
                return true;
            }

            return !in_array($st, ['nonaktif', 'tidak aktif', 'inactive', 'keluar', 'lulus', 'mutasi keluar', 'pindah', '0'], true);
        })->values();

        return [$aktif, $siswaCols];
    }

    private function getGuruNamaMap(): array
    {
        $gtkTable = $this->findTable(['guru', 'gurus', 'gtks', 'gtk', 'pegawai', 'pegawais', 'ptk', 'ptks']);
        [$gtkRows, $gtkCols] = $this->loadRowsWithSoftDelete($gtkTable);

        $guruNamaMap = [];
        $namaGuruCol = collect(['nama_lengkap', 'nama_guru', 'nama', 'name'])
            ->first(fn ($c) => in_array($c, $gtkCols, true));

        foreach ($gtkRows as $g) {
            if (!empty($g->id)) {
                $guruNamaMap[(int) $g->id] = trim((string) ($namaGuruCol ? ($g->{$namaGuruCol} ?? '') : ($g->nama ?? '')));
            }
        }

        return $guruNamaMap;
    }

    private function getJkLabelMap(): array
    {
        $map = [];
        if (Schema::hasTable('jenis_kelamin')) {
            foreach (DB::table('jenis_kelamin')->get() as $jkRow) {
                if (!empty($jkRow->id)) {
                    $map[(int) $jkRow->id] = strtolower(trim((string) ($jkRow->nama ?? $jkRow->keterangan ?? $jkRow->kode ?? '')));
                }
            }
        }

        return $map;
    }

    private function normalizeGender(object $siswa, array $jkLabelMap): string
    {
        $jkRaw = $siswa->id_jenis_kelamin ?? $siswa->jenis_kelamin_id ?? $siswa->jenis_kelamin ?? $siswa->jk ?? '';
        if (is_numeric($jkRaw) && isset($jkLabelMap[(int) $jkRaw])) {
            $jkStr = $jkLabelMap[(int) $jkRaw];
        } else {
            $jkStr = strtolower(trim((string) $jkRaw));
        }

        if (str_starts_with($jkStr, 'l') || $jkStr === '1') {
            return 'L';
        }
        if (str_starts_with($jkStr, 'p') || $jkStr === '2') {
            return 'P';
        }

        return '-';
    }

    private function isSiswaValid(object $siswa, array $siswaCols, string $nama): bool
    {
        $okNama = $nama !== '' && $nama !== '-';
        $okNisn = in_array('nisn', $siswaCols, true) ? !empty(trim((string) ($siswa->nisn ?? ''))) : true;
        $okNik  = in_array('nik', $siswaCols, true) ? !empty(trim((string) ($siswa->nik ?? ''))) : true;

        return $okNama && $okNisn && $okNik;
    }

    private function getRombelsForTingkat(Collection $kelasRows, array $kelasCols, int $tingkat): Collection
    {
        $rombels = $kelasRows->filter(function ($k) use ($tingkat, $kelasCols) {
            $tVal = in_array('tingkat', $kelasCols, true) ? (int) ($k->tingkat ?? 0) : 0;
            if ($tVal === $tingkat) {
                return true;
            }
            $namaKls = strtolower(trim((string) ($k->nama_kelas ?? '')));

            return preg_match('/\b' . $tingkat . '\b/i', $namaKls) === 1;
        })->values();

        if ($rombels->isNotEmpty()) {
            return $rombels;
        }

        return collect([
            (object) [
                'id' => null,
                'nama_kelas' => 'Kls ' . $tingkat,
                'tingkat' => $tingkat,
                'wali_kelas_id' => null,
            ],
        ]);
    }

    public function index()
    {
        $this->authorizeAccess(['kepsek_dashboard', 'dashboard_kepsek', 'dashboard'], 'read');

        $gtkTable    = $this->findTable(['guru', 'gurus', 'gtks', 'gtk', 'pegawai', 'pegawais', 'ptk', 'ptks']);
        $kelasTable  = $this->findTable(['kelas', 'rombels', 'rombongan_belajars']);
        $mutasiTable = $this->findTable(['mutasi', 'mutasi_siswa', 'mutasi_siswas', 'mutasis']);

        [$gtkRows] = $this->loadRowsWithSoftDelete($gtkTable);

        $totalPtk = $gtkRows->count();
        $pnsCount = $gtkRows->filter(function ($r) {
            $v = strtolower(trim((string) ($r->status_kepegawaian ?? $r->status_pegawai ?? $r->status ?? '')));
            return str_contains($v, 'pns') || str_contains($v, 'asn');
        })->count();

        $pppkCount = $gtkRows->filter(function ($r) {
            $v = strtolower(trim((string) ($r->status_kepegawaian ?? $r->status_pegawai ?? $r->status ?? '')));
            return str_contains($v, 'pppk') || str_contains($v, 'p3k');
        })->count();

        $honorerCount = $gtkRows->filter(function ($r) {
            $v = strtolower(trim((string) ($r->status_kepegawaian ?? $r->status_pegawai ?? $r->status ?? '')));
            return str_contains($v, 'honor') || str_contains($v, 'gtt') || str_contains($v, 'ptt');
        })->count();

        $tendikCount = $gtkRows->filter(function ($r) {
            $v = strtolower(trim((string) ($r->jenis_ptk ?? $r->kategori ?? $r->jabatan ?? $r->jenis ?? '')));
            return str_contains($v, 'tendik') || str_contains($v, 'tu') || str_contains($v, 'operator') || str_contains($v, 'pustaka') || str_contains($v, 'pegawai');
        })->count();

        $guruCount   = max(0, $totalPtk - $tendikCount);
        $serdikCount = $gtkRows->filter(function ($r) {
            $v = strtolower(trim((string) ($r->sertifikasi ?? $r->no_serdik ?? $r->status_sertifikasi ?? '')));
            return in_array($v, ['1', 'ya', 'sudah', 'serdik', 'true'], true)
                || (!empty($v) && !in_array($v, ['0', 'tidak', 'belum', '-'], true));
        })->count();

        [$aktifSiswa, $siswaCols] = $this->loadActiveSiswa();
        [$kelasRows] = $this->loadRowsWithSoftDelete($kelasTable);

        $totalSiswaAktif  = $aktifSiswa->count();
        $totalRombelAktif = $kelasRows->count();
        $totalKelasTarget = max(12, $totalRombelAktif);

        $mutasiMasuk = 0;
        $mutasiKeluar = 0;
        if ($mutasiTable) {
            foreach (DB::table($mutasiTable)->get() as $mr) {
                $j = strtolower(trim((string) ($mr->jenis_mutasi ?? $mr->jenis ?? '')));
                if (str_contains($j, 'masuk')) {
                    $mutasiMasuk++;
                } elseif ($j !== '') {
                    $mutasiKeluar++;
                }
            }
        }

        $persenValid = 100.0;
        if ($aktifSiswa->isNotEmpty()) {
            $validCnt = $aktifSiswa->filter(function ($r) use ($siswaCols) {
                $nama = trim((string) ($r->nama_lengkap ?? $r->nama ?? ''));
                return $this->isSiswaValid($r, $siswaCols, $nama);
            })->count();
            $persenValid = round(($validCnt / $aktifSiswa->count()) * 100, 1);
        }

        $totalDokumenKepeg = 6;

        return view('kepsek.dashboard', compact(
            'totalPtk',
            'pnsCount',
            'pppkCount',
            'honorerCount',
            'tendikCount',
            'guruCount',
            'serdikCount',
            'totalSiswaAktif',
            'totalRombelAktif',
            'totalKelasTarget',
            'mutasiMasuk',
            'mutasiKeluar',
            'persenValid',
            'totalDokumenKepeg'
        ));
    }

    public function rekapPtk(Request $request)
    {
        $this->authorizeAccess(['kepsek_rekap_ptk', 'rekap_ptk', 'gtk', 'ptk'], 'read');

        $gtkTable = $this->findTable(['guru', 'gurus', 'gtks', 'gtk', 'pegawai', 'pegawais', 'ptk', 'ptks']);
        [$rows] = $this->loadRowsWithSoftDelete($gtkTable);

        $mapped = $rows->map(function ($r, $idx) {
            $nama = trim((string) ($r->nama_lengkap ?? $r->nama_guru ?? $r->nama_pegawai ?? $r->nama ?? $r->name ?? 'PTK'));
            if ($nama === '') {
                $nama = 'PTK';
            }

            $parts = preg_split('/\s+/', $nama) ?: [];
            $initials = strtoupper(
                substr($parts[0] ?? 'P', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'T'), 0, 1)
            );

            $nip = trim((string) ($r->nip ?? $r->nuptk ?? $r->nik ?? '-')) ?: '-';
            $subNama = trim((string) ($r->email ?? $r->no_hp ?? $r->gelar ?? 'Pegawai Aktif')) ?: 'Pegawai Aktif';

            $statusRaw = strtolower(trim((string) ($r->status_kepegawaian ?? $r->status_pegawai ?? $r->status ?? 'honorer')));
            if (str_contains($statusRaw, 'pns') || str_contains($statusRaw, 'asn')) {
                $statusBadge = 'pns';
                $statusLabel = strtoupper((string) ($r->status_kepegawaian ?? $r->status_pegawai ?? 'PNS'));
                $statusGroup = 'PNS';
            } elseif (str_contains($statusRaw, 'pppk') || str_contains($statusRaw, 'p3k')) {
                $statusBadge = 'pppk';
                $statusLabel = strtoupper((string) ($r->status_kepegawaian ?? $r->status_pegawai ?? 'PPPK'));
                $statusGroup = 'PPPK';
            } else {
                $statusBadge = 'honorer';
                $statusLabel = 'HONORER';
                $statusGroup = 'HONORER';
            }

            $jenisRaw = strtolower(trim((string) ($r->jenis_ptk ?? $r->kategori ?? $r->jenis ?? '')));
            $jabatanRaw = trim((string) ($r->jabatan ?? $r->tugas_tambahan ?? $r->mapel ?? ''));
            $isTendik = str_contains($jenisRaw, 'tendik')
                || str_contains($jenisRaw, 'pegawai')
                || str_contains(strtolower($jabatanRaw), 'tu')
                || str_contains(strtolower($jabatanRaw), 'operator')
                || str_contains(strtolower($jabatanRaw), 'pustaka');

            $jenis = $isTendik ? 'Tendik' : 'Guru';
            $jabatan = $jabatanRaw !== '' ? $jabatanRaw : ($isTendik ? 'Tenaga Kependidikan' : 'Guru Kelas / Mapel');
            $tugasSub = trim((string) ($r->mapel ?? $r->mata_pelajaran ?? $r->unit_kerja ?? ($isTendik ? 'Administrasi Sekolah' : 'Pembelajaran Aktif'))) ?: '-';

            $sertRaw = strtolower(trim((string) ($r->sertifikasi ?? $r->no_serdik ?? $r->status_sertifikasi ?? '')));
            $hasSerdik = in_array($sertRaw, ['1', 'ya', 'sudah', 'serdik', 'true'], true)
                || (!empty($sertRaw) && !in_array($sertRaw, ['0', 'tidak', 'belum', '-'], true));

            $jkRaw = strtolower(trim((string) ($r->jenis_kelamin ?? $r->jk ?? $r->gender ?? '')));
            $jk = in_array($jkRaw, ['l', 'laki-laki', 'laki laki', 'male', '1'], true)
                ? 'L'
                : (in_array($jkRaw, ['p', 'perempuan', 'female', '2'], true) ? 'P' : '-');

            $pendRaw = strtolower(trim((string) ($r->pendidikan ?? $r->jenjang_pendidikan ?? $r->pendidikan_terakhir ?? '')));
            $isS1Div = str_contains($pendRaw, 's1') || str_contains($pendRaw, 's-1') || str_contains($pendRaw, 'd4') || str_contains($pendRaw, 'd-iv') || str_contains($pendRaw, 's2');

            return [
                'id'           => $r->id ?? ($idx + 1),
                'nama'         => $nama,
                'initials'     => $initials,
                'sub_nama'     => $subNama,
                'nip'          => $nip,
                'jenis'        => $jenis,
                'status_group' => $statusGroup,
                'status_badge' => $statusBadge,
                'status_label' => $statusLabel,
                'jabatan'      => $jabatan,
                'tugas_sub'    => $tugasSub,
                'sert_badge'   => $hasSerdik ? 'ok' : 'no',
                'sert_label'   => $hasSerdik ? 'Bersertifikat' : 'Belum Serdik',
                'has_serdik'   => $hasSerdik,
                'jk'           => $jk,
                'is_s1_div'    => $isS1Div,
            ];
        });

        $totalPtk    = $mapped->count();
        $lakiPtk     = $mapped->where('jk', 'L')->count();
        $perempPtk   = $mapped->where('jk', 'P')->count();
        $asnPppkCnt  = $mapped->whereIn('status_group', ['PNS', 'PPPK'])->count();
        $honorerCnt  = $mapped->where('status_group', 'HONORER')->count();
        $serdikCnt   = $mapped->where('has_serdik', true)->count();
        $s1DivCnt    = $mapped->where('is_s1_div', true)->count();
        $persenS1Div = $totalPtk > 0 ? round(($s1DivCnt / $totalPtk) * 100) : 0;

        $qSearch = strtolower(trim((string) $request->input('q', '')));
        $fJenis  = trim((string) $request->input('jenis', ''));
        $fStatus = trim((string) $request->input('status', ''));

        $filtered = $mapped->filter(function ($item) use ($qSearch, $fJenis, $fStatus) {
            if ($fJenis !== '' && strcasecmp($item['jenis'], $fJenis) !== 0) {
                return false;
            }
            if ($fStatus !== '') {
                if ($fStatus === 'ASN_PPPK') {
                    if (!in_array($item['status_group'], ['PNS', 'PPPK'], true)) {
                        return false;
                    }
                } elseif (strcasecmp($item['status_group'], $fStatus) !== 0) {
                    return false;
                }
            }
            if ($qSearch !== '') {
                $hay = strtolower($item['nama'] . ' ' . $item['nip'] . ' ' . $item['jabatan'] . ' ' . $item['tugas_sub']);
                if (!str_contains($hay, $qSearch)) {
                    return false;
                }
            }

            return true;
        })->values();

        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $ptkPaginator = new LengthAwarePaginator(
            $filtered->forPage($currentPage, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $currentPage,
            [
                'path'  => LengthAwarePaginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]
        );

        return view('kepsek.rekap_ptk', compact(
            'totalPtk',
            'lakiPtk',
            'perempPtk',
            'asnPppkCnt',
            'honorerCnt',
            'serdikCnt',
            'persenS1Div',
            'ptkPaginator'
        ));
    }

    public function rekapPtkShow(int $id)
    {
        $this->authorizeAccess(['kepsek_rekap_ptk', 'rekap_ptk', 'gtk', 'ptk'], 'read');

        $gtkTable = $this->findTable(['guru', 'gurus', 'gtks', 'gtk', 'pegawai', 'pegawais', 'ptk', 'ptks']);
        abort_if(!$gtkTable, 404, 'Data PTK tidak ditemukan.');

        $cols = Schema::getColumnListing($gtkTable);
        $q = DB::table($gtkTable)->where('id', $id);
        if (in_array('deleted_at', $cols, true)) {
            $q->whereNull('deleted_at');
        }
        $ptk = $q->first();
        abort_if(!$ptk, 404, 'Data PTK tidak ditemukan.');

        return view('kepsek.rekap_ptk_detail', compact('ptk'));
    }

    public function laporan(Request $request)
    {
        $this->authorizeAccess(['kepsek_laporan', 'laporan_kepegawaian', 'laporan', 'gtk', 'ptk'], 'read');

        [$activeTaLabel, $activeSemesterLabel] = $this->getActiveTahunAjaran();
        $fTa       = trim((string) $request->input('ta', $activeTaLabel ?: '2026/2027'));
        $fBulan    = trim((string) $request->input('bulan', 'Desember 2026'));
        $fJenis    = trim((string) $request->input('jenis', ''));
        $fDok      = strtolower(trim((string) $request->input('dokumen', '')));
        $taLabel   = $fTa !== '' ? $fTa : '2026/2027';
        $isPdfView = $request->boolean('pdf');

        $bulanLower = strtolower($fBulan);
        if (str_contains($bulanLower, 'januari') || str_contains($bulanLower, 'februari') || str_contains($bulanLower, 'maret') || str_contains($bulanLower, 'april') || str_contains($bulanLower, 'mei') || str_contains($bulanLower, 'juni')) {
            $semesterLabel = 'Semester Genap';
        } elseif (str_contains($bulanLower, 'juli') || str_contains($bulanLower, 'agustus') || str_contains($bulanLower, 'september') || str_contains($bulanLower, 'oktober') || str_contains($bulanLower, 'november') || str_contains($bulanLower, 'desember')) {
            $semesterLabel = 'Semester Ganjil';
        } else {
            $semesterLabel = $activeSemesterLabel ?: 'Semester Ganjil';
        }

        $gtkTable   = $this->findTable(['guru', 'gurus', 'gtks', 'gtk', 'pegawai', 'pegawais', 'ptk', 'ptks']);
        $kelasTable = $this->findTable(['kelas', 'rombels', 'rombongan_belajars']);

        [$allGtkRows] = $this->loadRowsWithSoftDelete($gtkTable);
        [$kelasRows]   = $this->loadRowsWithSoftDelete($kelasTable);

        $isTendikRow = function ($g): bool {
            $jenisRaw = strtolower(trim((string) ($g->jenis_ptk ?? $g->kategori ?? $g->jenis ?? '')));
            $jabRaw   = strtolower(trim((string) ($g->jabatan ?? $g->tugas_tambahan ?? '')));

            return str_contains($jenisRaw, 'tendik')
                || str_contains($jenisRaw, 'pegawai')
                || str_contains($jabRaw, 'tu')
                || str_contains($jabRaw, 'operator')
                || str_contains($jabRaw, 'pustaka');
        };

        $gtkRows = $allGtkRows->filter(function ($g) use ($fJenis, $isTendikRow) {
            if ($fJenis === '') {
                return true;
            }
            $tendik = $isTendikRow($g);
            if (strcasecmp($fJenis, 'Tendik') === 0) {
                return $tendik;
            }
            if (strcasecmp($fJenis, 'Guru') === 0) {
                return !$tendik;
            }

            return true;
        })->values();

        $pnsCount = 0;
        $pppkCount = 0;
        $honorerCount = 0;
        $tendikCount = 0;
        $tuCount = 0;
        $pustakaCount = 0;
        $serdikCount = 0;
        $ppgCount = 0;
        $totalJp = 0;
        $guruTerisiJp = 0;

        foreach ($gtkRows as $g) {
            $nama = trim((string) ($g->nama_lengkap ?? $g->nama_guru ?? $g->nama ?? $g->name ?? ''));
            $stRaw = strtolower(trim((string) ($g->status_kepegawaian ?? $g->status_pegawai ?? $g->status ?? 'honorer')));
            if (str_contains($stRaw, 'pns') || str_contains($stRaw, 'asn')) {
                $pnsCount++;
            } elseif (str_contains($stRaw, 'pppk') || str_contains($stRaw, 'p3k')) {
                $pppkCount++;
            } else {
                $honorerCount++;
            }

            if ($isTendikRow($g)) {
                $tendikCount++;
                $jabRaw = strtolower(trim((string) ($g->jabatan ?? $g->tugas_tambahan ?? '')));
                if (str_contains($jabRaw, 'pustaka')) {
                    $pustakaCount++;
                } else {
                    $tuCount++;
                }
            }

            $sertRaw = strtolower(trim((string) ($g->sertifikasi ?? $g->no_serdik ?? $g->status_sertifikasi ?? '')));
            if (in_array($sertRaw, ['1', 'ya', 'sudah', 'serdik', 'true'], true) || (!empty($sertRaw) && !in_array($sertRaw, ['0', 'tidak', 'belum', '-'], true))) {
                $serdikCount++;
            } elseif (str_contains($sertRaw, 'ppg')) {
                $ppgCount++;
            }

            $jpVal = (int) ($g->jam_mengajar ?? $g->jp ?? $g->beban_jp ?? 0);
            if ($jpVal > 0) {
                $totalJp += $jpVal;
                $guruTerisiJp++;
            } elseif ($nama !== '' && !$isTendikRow($g)) {
                $guruTerisiJp++;
            }
        }

        if ($totalJp === 0 && $allGtkRows->isEmpty() && $fJenis === '') {
            $totalJp = 432;
        }

        $totalRombel     = $kelasRows->count();
        $waliKelasCount  = $totalRombel;
        $guruTotalCount  = max(0, $gtkRows->count() - $tendikCount);
        $guruMapelCount  = max(0, $guruTotalCount - $waliKelasCount);
        $tendikLainCount = max(0, $tendikCount - $tuCount - $pustakaCount);

        $jenisLap = strtolower((string) $request->input('jenis_lap', ''));
        if ($jenisLap !== '' && strtolower((string) $request->input('format', '')) === 'xls') {
            $filename = "laporan_{$jenisLap}_" . now()->format('Ymd_His') . ".xls";
            $rowsHtml = '';
            $no = 1;
            foreach ($gtkRows as $g) {
                $nama = trim((string) ($g->nama_lengkap ?? $g->nama_guru ?? $g->nama ?? $g->name ?? '-'));
                $nip  = trim((string) ($g->nip ?? $g->nuptk ?? '-'));
                $st   = trim((string) ($g->status_kepegawaian ?? $g->status_pegawai ?? 'Honorer'));
                $jab  = trim((string) ($g->jabatan ?? 'Guru / Pegawai'));
                $rowsHtml .= "<tr>
                    <td style='text-align:center;'>{$no}</td>
                    <td>" . e($nama) . "</td>
                    <td>" . e($nip) . "</td>
                    <td>" . e($st) . "</td>
                    <td>" . e($jab) . "</td>
                </tr>";
                $no++;
            }

            $htmlXls = "<html><head><meta charset='UTF-8'></head><body>
                <h3>LAPORAN KEPEGAWAIAN (" . strtoupper(e($jenisLap)) . ")</h3>
                <p>Tahun Ajaran: " . e($fTa) . " (" . e($semesterLabel) . ") | Bulan: " . e($fBulan) . " | Jenis: " . e($fJenis ?: 'Semua PTK') . "</p>
                <table border='1' cellpadding='6' cellspacing='0'>
                    <thead>
                        <tr style='background:#E6F7F4; font-weight:bold;'>
                            <th>No</th>
                            <th>Nama PTK</th>
                            <th>NIP / NUPTK</th>
                            <th>Status</th>
                            <th>Jabatan</th>
                        </tr>
                    </thead>
                    <tbody>{$rowsHtml}</tbody>
                </table>
            </body></html>";

            return response($htmlXls, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Pragma'              => 'no-cache',
                'Expires'             => '0',
            ]);
        }

        return view('kepsek.laporan', compact(
            'taLabel',
            'semesterLabel',
            'totalJp',
            'guruTerisiJp',
            'pnsCount',
            'pppkCount',
            'honorerCount',
            'totalRombel',
            'waliKelasCount',
            'guruMapelCount',
            'serdikCount',
            'ppgCount',
            'tendikCount',
            'tuCount',
            'pustakaCount',
            'tendikLainCount',
            'fTa',
            'fBulan',
            'fJenis',
            'fDok',
            'isPdfView'
        ));
    }

    public function monitoring(Request $request)
    {
        $this->authorizeAccess(['kepsek_monitoring', 'monitoring_sekolah', 'monitoring', 'kesiswaan', 'dashboard'], 'read');

        $isExport = strtolower((string) $request->input('format', '')) === 'xls';

        [$taLabel, , $activeTaId] = $this->getActiveTahunAjaran();
        $fTa   = trim((string) $request->input('ta', $taLabel));
        $fFase = trim((string) $request->input('fase', ''));

        $selectedTaId = $this->resolveTahunAjaranIdByLabel($fTa, $activeTaId);
        $kelasTable   = $this->findTable(['kelas', 'rombels', 'rombongan_belajars']);

        [$kelasRows, $kelasCols] = $this->loadRowsWithSoftDelete(
            $kelasTable,
            ['tingkat', 'id']
        );
        [$siswaRows, $siswaCols] = $this->loadActiveSiswa();
        $siswaToKelasId = $this->buildSiswaToKelasMap($selectedTaId);
        $guruNamaMap    = $this->getGuruNamaMap();
        $jkLabelMap     = $this->getJkLabelMap();

        $kIdCol = collect(['kelas_id', 'rombel_id', 'rombongan_belajar_id', 'id_kelas', 'id_rombel'])
            ->first(fn ($c) => in_array($c, $siswaCols, true));
        $kNameCol = collect(['nama_kelas', 'nama_rombel', 'kelas', 'rombel'])
            ->first(fn ($c) => in_array($c, $siswaCols, true));
        $sTingkatCol = collect(['tingkat', 'tingkat_kelas', 'level'])
            ->first(fn ($c) => in_array($c, $siswaCols, true));

        $normalizeFase = function (?string $val): string {
            $clean = strtoupper(trim((string) $val));
            $clean = preg_replace('/^FASE\s*/i', '', $clean);
            $clean = preg_replace('/\s*\(.*\)$/', '', $clean);
            return trim($clean);
        };
        $fFaseNorm = $normalizeFase($fFase);

        $faseMap = [
            1 => 'Fase A', 2 => 'Fase A',
            3 => 'Fase B', 4 => 'Fase B',
            5 => 'Fase C', 6 => 'Fase C',
        ];

        $tingkatCards = collect(range(1, 6))->map(function ($tingkat) use (
            $kelasRows, $kelasCols, $siswaRows, $siswaCols,
            $siswaToKelasId, $kIdCol, $kNameCol, $sTingkatCol,
            $guruNamaMap, $jkLabelMap, $faseMap
        ) {
            $fase = $faseMap[$tingkat] ?? 'Fase A';
            $rombelsTingkat = $this->getRombelsForTingkat($kelasRows, $kelasCols, $tingkat);

            $rombelItems = [];
            $totalSiswaTingkat = 0;
            $lakiTingkat = 0;
            $perempTingkat = 0;
            $validSiswaTingkat = 0;

            foreach ($rombelsTingkat as $rb) {
                $rbId   = $rb->id ?? null;
                $rbNama = trim((string) ($rb->nama_kelas ?? ('Kls ' . $tingkat))) ?: ('Kls ' . $tingkat);

                $siswaRombel = $siswaRows->filter(function ($s) use (
                    $rbId, $rbNama, $tingkat, $siswaToKelasId, $kIdCol, $kNameCol, $sTingkatCol
                ) {
                    $sId = (int) ($s->id ?? 0);
                    if (!is_null($rbId) && isset($siswaToKelasId[$sId]) && (int) $siswaToKelasId[$sId] === (int) $rbId) {
                        return true;
                    }
                    if ($kIdCol && !is_null($rbId) && (int) ($s->{$kIdCol} ?? 0) === (int) $rbId) {
                        return true;
                    }
                    if ($kNameCol && !empty($s->{$kNameCol})) {
                        $a = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $s->{$kNameCol}));
                        $b = strtolower(preg_replace('/[^a-z0-9]/i', '', $rbNama));
                        if ($a !== '' && $a === $b) {
                            return true;
                        }
                    }
                    if ($sTingkatCol && (int) ($s->{$sTingkatCol} ?? 0) === $tingkat) {
                        return true;
                    }

                    return false;
                })->values();

                $jml = $siswaRombel->count();
                $totalSiswaTingkat += $jml;

                foreach ($siswaRombel as $sr) {
                    $jk = $this->normalizeGender($sr, $jkLabelMap);
                    if ($jk === 'L') {
                        $lakiTingkat++;
                    } elseif ($jk === 'P') {
                        $perempTingkat++;
                    }

                    $nama = trim((string) ($sr->nama_lengkap ?? $sr->nama ?? ''));
                    if ($this->isSiswaValid($sr, $siswaCols, $nama)) {
                        $validSiswaTingkat++;
                    }
                }

                $waliId = (int) ($rb->wali_kelas_id ?? $rb->guru_id ?? 0);
                $waliNama = ($waliId > 0 && !empty($guruNamaMap[$waliId]))
                    ? $guruNamaMap[$waliId]
                    : (trim((string) ($rb->wali_kelas ?? '')) ?: 'Belum Ditentukan');

                $rombelItems[] = [
                    'id'         => $rbId,
                    'nama_kelas' => $rbNama,
                    'jumlah'     => $jml,
                    'wali_kelas' => $waliNama,
                ];
            }

            $isFullValid = $totalSiswaTingkat === 0 || $validSiswaTingkat === $totalSiswaTingkat;
            $validLabel  = $isFullValid ? '100% Valid' : ($validSiswaTingkat . '/' . $totalSiswaTingkat . ' Valid');

            return [
                'tingkat'       => $tingkat,
                'kode'          => 'KLS ' . $tingkat,
                'judul'         => 'Tingkat Kelas ' . $tingkat . ' (' . $fase . ')',
                'fase'          => $fase,
                'rombel_items'  => $rombelItems,
                'rombel_count'  => count($rombelItems),
                'total_siswa'   => $totalSiswaTingkat,
                'laki'          => $lakiTingkat,
                'perempuan'     => $perempTingkat,
                'valid_count'   => $validSiswaTingkat,
                'is_full_valid' => $isFullValid,
                'valid_label'   => $validLabel,
            ];
        });

        $filteredCards = $tingkatCards->filter(function ($card) use ($fFaseNorm, $normalizeFase) {
            if ($fFaseNorm === '') {
                return true;
            }
            return $normalizeFase($card['fase'] ?? '') === $fFaseNorm;
        })->values();

        if ($isExport) {
            $filename = "monitoring_sekolah_" . now()->format('Ymd_His') . ".xls";
            $rowsHtml = '';
            $no = 1;
            foreach ($filteredCards as $tc) {
                $ringkasRombel = collect($tc['rombel_items'])
                    ->map(fn ($r) => $r['nama_kelas'] . ' (' . $r['jumlah'] . ' Siswa - Wali: ' . $r['wali_kelas'] . ')')
                    ->implode('; ');
                $rowsHtml .= "<tr>
                    <td style='text-align:center;'>{$no}</td>
                    <td>" . e($tc['judul']) . "</td>
                    <td>" . e($ringkasRombel) . "</td>
                    <td style='text-align:center;'>" . (int) $tc['total_siswa'] . "</td>
                    <td style='text-align:center;'>" . (int) $tc['laki'] . " L / " . (int) $tc['perempuan'] . " P</td>
                    <td>" . e($tc['valid_label']) . "</td>
                </tr>";
                $no++;
            }

            $htmlXls = "<html><head><meta charset='UTF-8'></head><body>
                <h3>MONITORING SEKOLAH — REKAP TINGKAT &amp; ROMBEL</h3>
                <p>Tahun Ajaran: " . e($fTa) . " | Fase: " . e($fFase ?: 'Semua Fase') . "</p>
                <table border='1' cellpadding='6' cellspacing='0'>
                    <thead>
                        <tr style='background:#E6F7F4; font-weight:bold;'>
                            <th>No</th>
                            <th>Tingkat Kelas</th>
                            <th>Rombel &amp; Wali Kelas</th>
                            <th>Total Siswa</th>
                            <th>L / P</th>
                            <th>Status Validasi</th>
                        </tr>
                    </thead>
                    <tbody>{$rowsHtml}</tbody>
                </table>
            </body></html>";

            return response($htmlXls, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Pragma'              => 'no-cache',
                'Expires'             => '0',
            ]);
        }

        $totalRombelAll = $filteredCards->sum('rombel_count');
        $totalSiswaAll  = $filteredCards->sum('total_siswa');

        return view('kepsek.monitoring', compact(
            'filteredCards',
            'fTa',
            'fFase',
            'totalRombelAll',
            'totalSiswaAll'
        ));
    }

    public function monitoringShow(Request $request, int $tingkat)
    {
        $this->authorizeAccess(['kepsek_monitoring', 'monitoring_sekolah', 'monitoring', 'kesiswaan', 'dashboard'], 'read');

        abort_if($tingkat < 1 || $tingkat > 6, 404, 'Tingkat kelas tidak ditemukan.');

        [$taLabel, , $activeTaId] = $this->getActiveTahunAjaran();
        $selectedTaId = $this->resolveTahunAjaranIdByLabel((string) $request->input('ta', $taLabel), $activeTaId);
        $kelasTable   = $this->findTable(['kelas', 'rombels', 'rombongan_belajars']);

        [$kelasRows, $kelasCols] = $this->loadRowsWithSoftDelete(
            $kelasTable,
            ['tingkat', 'id']
        );
        [$siswaRows, $siswaCols] = $this->loadActiveSiswa();
        $siswaToKelasId = $this->buildSiswaToKelasMap($selectedTaId);
        $guruNamaMap    = $this->getGuruNamaMap();
        $jkLabelMap     = $this->getJkLabelMap();

        $faseMap = [
            1 => 'Fase A', 2 => 'Fase A',
            3 => 'Fase B', 4 => 'Fase B',
            5 => 'Fase C', 6 => 'Fase C',
        ];
        $fase = $faseMap[$tingkat] ?? 'Fase A';

        $rombelsTingkat = $this->getRombelsForTingkat($kelasRows, $kelasCols, $tingkat);

        $waliList = $rombelsTingkat->map(function ($rb) use ($tingkat, $guruNamaMap) {
            $namaKls = trim((string) ($rb->nama_kelas ?? ('Kls ' . $tingkat))) ?: ('Kls ' . $tingkat);
            $waliId  = (int) ($rb->wali_kelas_id ?? $rb->guru_id ?? 0);
            $wali    = ($waliId > 0 && !empty($guruNamaMap[$waliId]))
                ? $guruNamaMap[$waliId]
                : (trim((string) ($rb->wali_kelas ?? '')) ?: 'Belum Ditentukan');

            return [
                'kelas' => $namaKls,
                'wali'  => $wali,
            ];
        });

        $kelasIdToNama = [];
        foreach ($kelasRows as $kr) {
            if (!empty($kr->id)) {
                $kelasIdToNama[(int) $kr->id] = trim((string) ($kr->nama_kelas ?? ('Kelas ' . $kr->id)));
            }
        }

        $rombelIds = $rombelsTingkat->pluck('id')->filter()->map(fn ($v) => (int) $v)->all();
        $rombelNamesNorm = $waliList->map(fn ($w) => strtolower(preg_replace('/[^a-z0-9]/i', '', $w['kelas'])))->all();

        $kIdCol = collect(['kelas_id', 'rombel_id', 'rombongan_belajar_id', 'id_kelas', 'id_rombel'])
            ->first(fn ($c) => in_array($c, $siswaCols, true));
        $kNameCol = collect(['nama_kelas', 'nama_rombel', 'kelas', 'rombel'])
            ->first(fn ($c) => in_array($c, $siswaCols, true));
        $sTingkatCol = collect(['tingkat', 'tingkat_kelas', 'level'])
            ->first(fn ($c) => in_array($c, $siswaCols, true));

        $siswaTingkat = $siswaRows->filter(function ($s) use (
            $siswaToKelasId, $rombelIds, $rombelNamesNorm, $tingkat, $kIdCol, $kNameCol, $sTingkatCol
        ) {
            $sId = (int) ($s->id ?? 0);
            if (!empty($rombelIds) && isset($siswaToKelasId[$sId]) && in_array((int) $siswaToKelasId[$sId], $rombelIds, true)) {
                return true;
            }
            if ($kIdCol && !empty($rombelIds) && in_array((int) ($s->{$kIdCol} ?? 0), $rombelIds, true)) {
                return true;
            }
            if ($kNameCol && !empty($s->{$kNameCol})) {
                $norm = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $s->{$kNameCol}));
                if (in_array($norm, $rombelNamesNorm, true)) {
                    return true;
                }
            }
            if ($sTingkatCol && (int) ($s->{$sTingkatCol} ?? 0) === $tingkat) {
                return true;
            }

            return false;
        })->values();

        $qSearch = strtolower(trim((string) $request->input('q', '')));
        $fRombel = strtolower(trim((string) $request->input('rombel', '')));
        $fRombelNorm = strtolower(preg_replace('/[^a-z0-9]/i', '', $fRombel));

        $mappedSiswa = $siswaTingkat->map(function ($s) use ($siswaCols, $siswaToKelasId, $kelasIdToNama, $kIdCol, $kNameCol, $jkLabelMap) {
            $sId  = (int) ($s->id ?? 0);
            $nama = trim((string) ($s->nama_lengkap ?? $s->nama_siswa ?? $s->nama ?? $s->name ?? 'Peserta Didik'));
            $nisn = trim((string) ($s->nisn ?? '-')) ?: '-';
            $nik  = trim((string) ($s->nik ?? '-')) ?: '-';

            $kls = '';
            if (isset($siswaToKelasId[$sId]) && isset($kelasIdToNama[(int) $siswaToKelasId[$sId]])) {
                $kls = $kelasIdToNama[(int) $siswaToKelasId[$sId]];
            } elseif ($kNameCol && !empty($s->{$kNameCol})) {
                $kls = trim((string) $s->{$kNameCol});
            } elseif ($kIdCol && !empty($s->{$kIdCol}) && isset($kelasIdToNama[(int) $s->{$kIdCol}])) {
                $kls = $kelasIdToNama[(int) $s->{$kIdCol}];
            }
            if ($kls === '') {
                $kls = '-';
            }

            return [
                'nama'     => $nama,
                'nisn'     => $nisn,
                'nik'      => $nik,
                'kelas'    => $kls,
                'jk'       => $this->normalizeGender($s, $jkLabelMap),
                'is_valid' => $this->isSiswaValid($s, $siswaCols, $nama),
            ];
        })->filter(function ($item) use ($qSearch, $fRombelNorm) {
            if ($fRombelNorm !== '') {
                $itemKlsNorm = strtolower(preg_replace('/[^a-z0-9]/i', '', $item['kelas']));
                if ($itemKlsNorm !== $fRombelNorm) {
                    return false;
                }
            }
            if ($qSearch !== '') {
                $hay = strtolower($item['nama'] . ' ' . $item['nisn'] . ' ' . $item['nik'] . ' ' . $item['kelas']);
                if (!str_contains($hay, $qSearch)) {
                    return false;
                }
            }

            return true;
        })->values();

        $totalSiswa = $mappedSiswa->count();
        $lakiCnt    = $mappedSiswa->where('jk', 'L')->count();
        $perempCnt  = $mappedSiswa->where('jk', 'P')->count();
        $validCnt   = $mappedSiswa->where('is_valid', true)->count();

        return view('kepsek.monitoring_detail', compact(
            'tingkat',
            'fase',
            'waliList',
            'mappedSiswa',
            'totalSiswa',
            'lakiCnt',
            'perempCnt',
            'validCnt',
            'fRombel'
        ));
    }
}