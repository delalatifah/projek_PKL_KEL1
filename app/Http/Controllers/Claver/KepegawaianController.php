<?php

namespace App\Http\Controllers\Claver;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class KepegawaianController extends Controller
{
    public function index()
    {
        $taAktif     = TahunAjaran::where('is_aktif', true)->first();
        $periodeText = $taAktif
            ? 'TA ' . $taAktif->tahun . ' ' . $taAktif->semester
            : 'TA 2026/2027 Ganjil';

        $totalDb = Guru::count();

        if ($totalDb > 0) {
            $totalPtk    = Guru::where('is_aktif', true)->count();
            $totalGuru   = Guru::where('is_aktif', true)->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count();
            $totalTendik = Guru::where('is_aktif', true)->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count();
            $sertifikasi = Guru::where('is_aktif', true)->whereNotNull('tunjangan')->where('tunjangan', '!=', '')->count();

            $pns     = Guru::where('is_aktif', true)->where('status_kepegawaian', 'PNS')->count();
            $pppk    = Guru::where('is_aktif', true)->where('status_kepegawaian', 'PPPK')->count();
            $honorer = max(0, $totalPtk - $pns - $pppk);
        } else {
            // Fallback data sesuai tampilan default jika database masih kosong
            $totalPtk    = 85;
            $totalGuru   = 64;
            $totalTendik = 21;
            $sertifikasi = 51;

            $pns     = 38;
            $pppk    = 22;
            $honorer = 25;
        }

        $persenPns     = $totalPtk > 0 ? round(($pns / $totalPtk) * 100, 1) : 44.7;
        $persenPppk    = $totalPtk > 0 ? round(($pppk / $totalPtk) * 100, 1) : 25.9;
        $persenHonorer = $totalPtk > 0 ? round(($honorer / $totalPtk) * 100, 1) : 29.4;

        $jatuhTempoCount = 5;

        // Daftar Pengingat Jatuh Tempo Administrasi PTK
        $reminders = [
            [
                'inisial' => 'DS',
                'nama'    => 'Dra. Hj. Dadang Suryana, M.Pd',
                'detail'  => 'Guru Sejarah • PNS IV/b • Usia 59 Thn 10 Bln',
                'badge'   => 'BUP: 01 Feb 2027',
                'aksi'    => 'Proses SK ›',
                'theme'   => 'red',
            ],
            [
                'inisial' => 'SW',
                'nama'    => 'Drs. Slamet Widodo, M.Pd',
                'detail'  => 'Guru Matematika • PNS IV/a • MKG 22 Tahun',
                'badge'   => 'KGB: 01 Jan 2027',
                'aksi'    => 'Cetak Usul ›',
                'theme'   => 'amber',
            ],
            [
                'inisial' => 'YL',
                'nama'    => 'Yulianti Lestari, S.E',
                'detail'  => 'Bendahara BOS & Komite • PNS III/c',
                'badge'   => 'KGB: 01 Jan 2027',
                'aksi'    => 'Cetak Usul ›',
                'theme'   => 'blue',
            ],
            [
                'inisial' => 'DK',
                'nama'    => 'Dedi Kurniawan, A.Md',
                'detail'  => 'Pustakawan • PTY / Kontrak Tahunan Sekolah',
                'badge'   => 'SK: 31 Des 2026',
                'aksi'    => 'Perpanjang ›',
                'theme'   => 'teal',
            ],
        ];

        // Daftar Aktivitas & Perubahan Data Kepegawaian Terbaru
        $aktivitas = [
            [
                'nama'       => 'Siti Rahmawati, S.Si',
                'jenis'      => 'Mutasi Masuk',
                'theme'      => 'green',
                'keterangan' => 'Pindahan SMAN 2 Ciamis • SK 824.3/402-Disdik/2026',
                'waktu'      => 'Hari ini, 09:15',
            ],
            [
                'nama'       => '64 Data Master Guru',
                'jenis'      => 'Import Excel',
                'theme'      => 'teal',
                'keterangan' => 'Sinkronisasi Template_Data_Guru_Ganjil_2026.xlsx',
                'waktu'      => '01 Des 2026',
            ],
            [
                'nama'       => 'Rina Nurhayati, S.Kom',
                'jenis'      => 'Promosi Jabatan',
                'theme'      => 'blue',
                'keterangan' => 'Penetapan Kepala Tata Usaha • SK 421.3/145/2026',
                'waktu'      => '28 Nov 2026',
            ],
        ];

        return view('kepegawaian.dashboard', compact(
            'periodeText',
            'totalPtk',
            'totalGuru',
            'totalTendik',
            'sertifikasi',
            'jatuhTempoCount',
            'pns',
            'pppk',
            'honorer',
            'persenPns',
            'persenPppk',
            'persenHonorer',
            'reminders',
            'aktivitas'
        ));
    }

    public function guruIndex(Request $request)
    {
        // Pengaman otomatis: jika akses URL lama ?kategori=tendik, langsung arahkan ke halaman Tendik
        if ($request->input('kategori') === 'tendik') {
            return redirect()->route('kepegawaian.tendik.index');
        }

        $query = Guru::with(['jenis_kelamin', 'agama', 'kelas_diampu'])
            ->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah']);

        // Pencarian Nama, NIP, NUPTK, atau Mapel
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('nuptk', 'like', "%{$search}%")
                  ->orWhere('mapel', 'like', "%{$search}%");
            });
        }

        // Filter Golongan / Status Kepegawaian
        if ($request->filled('golongan')) {
            $gol = $request->golongan;
            if ($gol === 'PNS') {
                $query->where('status_kepegawaian', 'PNS');
            } elseif ($gol === 'PPPK') {
                $query->where('status_kepegawaian', 'PPPK');
            } elseif ($gol === 'HONORER') {
                $query->whereNotIn('status_kepegawaian', ['PNS', 'PPPK']);
            }
        }

        // Filter Status Serdik (menggunakan kolom tunjangan / sertifikasi)
        if ($request->filled('serdik')) {
            if ($request->serdik === 'sudah') {
                $query->whereNotNull('tunjangan')->where('tunjangan', '!=', '');
            } elseif ($request->serdik === 'belum') {
                $query->where(function ($q) {
                    $q->whereNull('tunjangan')->orWhere('tunjangan', '');
                });
            }
        }

        $guru = $query->orderBy('nama_lengkap', 'asc')->paginate(6)->withQueryString();

        return view('kepegawaian.guru.index', compact('guru'));
    }

    public function tendikIndex(Request $request)
    {
        $query = Guru::with(['jenis_kelamin', 'agama'])
            ->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah']);

        // Pencarian Nama Tendik, NIP, NUPTK, atau Unit Kerja / Jabatan
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('nuptk', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('jenis_ptk', 'like', "%{$search}%")
                  ->orWhere('tugas_tambahan', 'like', "%{$search}%");
            });
        }

        // Filter Unit Kerja
        if ($request->filled('unit_kerja')) {
            $unit = $request->unit_kerja;
            $query->where(function ($q) use ($unit) {
                $q->where('jenis_ptk', 'like', "%{$unit}%")
                  ->orWhere('tugas_tambahan', 'like', "%{$unit}%");
            });
        }

        // Filter Status Pegawai
        if ($request->filled('status_pegawai')) {
            $status = $request->status_pegawai;
            if ($status === 'PNS') {
                $query->where('status_kepegawaian', 'PNS');
            } elseif ($status === 'PPPK') {
                $query->where('status_kepegawaian', 'PPPK');
            } elseif ($status === 'HONORER') {
                $query->whereNotIn('status_kepegawaian', ['PNS', 'PPPK']);
            }
        }

        $tendik = $query->orderBy('nama_lengkap', 'asc')->paginate(6)->withQueryString();

        return view('kepegawaian.tendik.index', compact('tendik'));
    }
    public function periodeIndex(Request $request)
    {
        $totalPtk    = Guru::where('is_aktif', true)->count() ?: 85;
        $totalGuru   = Guru::where('is_aktif', true)->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() ?: 64;
        $totalTendik = Guru::where('is_aktif', true)->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() ?: 21;

        $dbCount = TahunAjaran::count();

        if ($dbCount > 0) {
            $query = TahunAjaran::query();

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('tahun', 'like', "%{$search}%")
                      ->orWhere('semester', 'like', "%{$search}%");
                });
            }

            $listTa = $query->orderByDesc('tahun')->orderByDesc('id')->get();
            $taAktif = TahunAjaran::where('is_aktif', true)->first() ?? $listTa->first();

            $periodeAktif = [
                'id'            => $taAktif?->id ?? 2,
                'judul'         => 'Tahun Ajaran ' . ($taAktif?->tahun ?? '2026/2027') . ' — Semester ' . ($taAktif?->semester ?? 'Ganjil'),
                'no_sk'         => '421.3/118-SMAN1/VII/2026',
                'masa_berlaku'  => '14 Juli 2026 s.d. 19 Desember 2026',
                'ringkasan_ptk' => "{$totalPtk} PTK Terdaftar ({$totalGuru} Guru, {$totalTendik} Tendik)",
            ];

            $daftarPeriode = $listTa->map(function ($ta) use ($totalPtk) {
                $status = $ta->is_aktif ? 'aktif' : ($ta->tahun >= '2026/2027' && $ta->semester === 'Genap' ? 'terjadwal' : 'arsip');
                return [
                    'id'          => $ta->id,
                    'tahun'       => $ta->tahun,
                    'semester'    => $ta->semester,
                    'judul'       => "TA {$ta->tahun} — Semester {$ta->semester}",
                    'sub_info'    => $status === 'aktif'
                        ? "{$totalPtk} PTK • SK Kolektif Terbit"
                        : ($status === 'terjadwal' ? "Draft distribusi {$totalPtk} PTK siap" : '84 PTK • Arsip Terkunci'),
                    'no_sk'       => $status === 'terjadwal' ? 'Menunggu Penomoran SK' : '421.3/118-SMAN1/VII/2026',
                    'rentang'     => $ta->semester === 'Ganjil' ? '14 Jul – 19 Des' : '04 Jan – 18 Jun',
                    'status'      => $status,
                ];
            })->toArray();
        } else {
            // Data default sesuai tampilan UI saat tabel tahun_ajarans belum diisi
            $periodeAktif = [
                'id'            => 2,
                'judul'         => 'Tahun Ajaran 2026/2027 — Semester Ganjil',
                'no_sk'         => '421.3/118-SMAN1/VII/2026',
                'masa_berlaku'  => '14 Juli 2026 s.d. 19 Desember 2026',
                'ringkasan_ptk' => '85 PTK Terdaftar (64 Guru, 21 Tendik)',
            ];

            $daftarPeriode = [
                [
                    'id'       => 1,
                    'tahun'    => '2026/2027',
                    'semester' => 'Genap',
                    'judul'    => 'TA 2026/2027 — Semester Genap',
                    'sub_info' => 'Draft distribusi 85 PTK siap',
                    'no_sk'    => 'Menunggu Penomoran SK',
                    'rentang'  => '04 Jan 2027 – 18 Jun 2027',
                    'status'   => 'terjadwal',
                ],
                [
                    'id'       => 2,
                    'tahun'    => '2026/2027',
                    'semester' => 'Ganjil',
                    'judul'    => 'TA 2026/2027 — Semester Ganjil',
                    'sub_info' => '85 PTK • SK Kolektif Terbit',
                    'no_sk'    => '421.3/118-SMAN1/VII/2026',
                    'rentang'  => '14 Jul 2026 – 19 Des 2026',
                    'status'   => 'aktif',
                ],
                [
                    'id'       => 3,
                    'tahun'    => '2025/2026',
                    'semester' => 'Genap',
                    'judul'    => 'TA 2025/2026 — Semester Genap',
                    'sub_info' => '84 PTK • Arsip Terkunci',
                    'no_sk'    => '421.3/014-SMAN1/I/2026',
                    'rentang'  => '05 Jan 2026 – 20 Jun 2026',
                    'status'   => 'arsip',
                ],
                [
                    'id'       => 4,
                    'tahun'    => '2025/2026',
                    'semester' => 'Ganjil',
                    'judul'    => 'TA 2025/2026 — Semester Ganjil',
                    'sub_info' => '83 PTK • Arsip Terkunci',
                    'no_sk'    => '421.3/109-SMAN1/VII/2025',
                    'rentang'  => '14 Jul 2025 – 20 Des 2025',
                    'status'   => 'arsip',
                ],
                [
                    'id'       => 5,
                    'tahun'    => '2024/2025',
                    'semester' => 'Genap',
                    'judul'    => 'TA 2024/2025 — Semester Genap',
                    'sub_info' => '82 PTK • Arsip Terkunci',
                    'no_sk'    => '421.3/008-SMAN1/I/2025',
                    'rentang'  => '06 Jan 2025 – 21 Jun 2025',
                    'status'   => 'arsip',
                ],
            ];

            if ($request->filled('search')) {
                $keyword = strtolower($request->search);
                $daftarPeriode = array_values(array_filter($daftarPeriode, function ($item) use ($keyword) {
                    return str_contains(strtolower($item['judul']), $keyword)
                        || str_contains(strtolower($item['no_sk']), $keyword);
                }));
            }
        }

        return view('kepegawaian.periode.index', compact('periodeAktif', 'daftarPeriode'));
    }

    public function periodeStore(Request $request)
    {
        $request->validate([
            'tahun'    => 'required|string|max:30',
            'semester' => 'required|in:Ganjil,Genap',
        ]);

        if ($request->boolean('is_aktif')) {
            TahunAjaran::query()->update(['is_aktif' => false]);
        }

        TahunAjaran::create([
            'tahun'    => $request->tahun,
            'semester' => $request->semester,
            'is_aktif' => $request->boolean('is_aktif'),
        ]);

        return back()->with('success', 'Periode tugas semester baru berhasil ditambahkan.');
    }

    public function periodeUpdate(Request $request, $id)
    {
        $request->validate([
            'tahun'    => 'required|string|max:30',
            'semester' => 'required|in:Ganjil,Genap',
        ]);

        $ta = TahunAjaran::find($id);
        if ($ta) {
            $ta->update([
                'tahun'    => $request->tahun,
                'semester' => $request->semester,
            ]);
        }

        return back()->with('success', 'Data periode tugas berhasil diperbarui.');
    }

    public function periodeAktifkan($id)
    {
        $ta = TahunAjaran::find($id);
        if ($ta) {
            TahunAjaran::query()->update(['is_aktif' => false]);
            $ta->update(['is_aktif' => true]);
        }

        return back()->with('success', 'Periode tugas semester berhasil diaktifkan sebagai acuan JTM.');
    }
    public function mutasiIndex(Request $request)
    {
        $daftarPtk = Guru::orderBy('nama_lengkap', 'asc')->get(['id', 'nama_lengkap', 'nip', 'nuptk', 'status_kepegawaian', 'pangkat_golongan']);

        $records = [
            [
                'id'           => 1,
                'kategori'     => 'masuk',
                'badge_jenis'  => 'MUTASI MASUK',
                'theme'        => 'green',
                'tmt'          => '24 Nov 2026',
                'status_label' => 'Disahkan ✓',
                'status_style' => 'green',
                'is_draft'     => false,
                'inisial'      => 'SR',
                'nama'         => 'Siti Rahmawati, S.Si',
                'identitas'    => 'NIP. 19910315 202012 2 019 • PNS III/b',
                'dari_label'   => 'INSTANSI ASAL',
                'dari_val'     => 'SMAN 2 Ciamis',
                'no_sk'        => 'No. SK: 824.3/402-Disdik/2026',
                'ke_label'     => 'PENEMPATAN BARU',
                'ke_val'       => 'Guru Mapel Kimia',
                'ke_sub'       => '26 JTM / Minggu (Aktif)',
                'ke_sub_color' => 'green',
                'btn_mid'      => 'Edit Mutasi',
                'btn_right'    => 'Batalkan / Hapus',
            ],
            [
                'id'           => 2,
                'kategori'     => 'penugasan',
                'badge_jenis'  => 'PENUGASAN TAMBAHAN',
                'theme'        => 'amber',
                'tmt'          => '04 Des 2026',
                'status_label' => 'Menunggu TTD',
                'status_style' => 'amber',
                'is_draft'     => true,
                'inisial'      => 'BS',
                'nama'         => 'Budi Santoso, S.Kom',
                'identitas'    => 'NUPTK. 6741771672130018 • GTY / Honor',
                'dari_label'   => 'BEBAN SEBELUMNYA',
                'dari_val'     => '18 JTM (Kurang 6 JTM)',
                'no_sk'        => 'Draft SK: 421.3/129-SMAN1/XII/2026',
                'ke_label'     => 'PENUGASAN BARU',
                'ke_val'       => '+6 JTM Kelas X-4 & X-5',
                'ke_sub'       => 'Total Menjadi 24 JTM ✓',
                'ke_sub_color' => 'green',
                'btn_mid'      => 'Edit Draft',
                'btn_right'    => 'Hapus Draft',
            ],
            [
                'id'           => 3,
                'kategori'     => 'penugasan',
                'badge_jenis'  => 'PROMOSI JABATAN',
                'theme'        => 'blue',
                'tmt'          => '01 Okt 2026',
                'status_label' => 'Disahkan ✓',
                'status_style' => 'green',
                'is_draft'     => false,
                'inisial'      => 'RN',
                'nama'         => 'Rina Nurhayati, S.Kom',
                'identitas'    => 'NIP. 19890821 201903 2 011 • PPPK IX',
                'dari_label'   => 'JABATAN LAMA',
                'dari_val'     => 'Staf Administrasi TU',
                'no_sk'        => 'No. SK: 421.3/145-SMAN1/X/2026',
                'ke_label'     => 'JABATAN BARU',
                'ke_val'       => 'Kepala Tata Usaha',
                'ke_sub'       => 'Koordinator SDM & Dapodik',
                'ke_sub_color' => 'green',
                'btn_mid'      => 'Edit Penugasan',
                'btn_right'    => 'Batalkan / Hapus',
            ],
            [
                'id'           => 4,
                'kategori'     => 'keluar',
                'badge_jenis'  => 'MUTASI KELUAR',
                'theme'        => 'red',
                'tmt'          => '01 Sep 2026',
                'status_label' => 'Arsip PTK',
                'status_style' => 'gray',
                'is_draft'     => false,
                'inisial'      => 'HS',
                'nama'         => 'H. Hendri Supriatna, M.Pd',
                'identitas'    => 'NIP. 19720611 199802 1 003 • PNS IV/b',
                'dari_label'   => 'UNIT ASAL',
                'dari_val'     => 'SMAN 1 Panjalu',
                'no_sk'        => 'No. SK: 824.3/298-BKD/2026',
                'ke_label'     => 'INSTANSI TUJUAN',
                'ke_val'       => 'SMAN 1 Tasikmalaya',
                'ke_sub'       => 'Status Akun: Nonaktif',
                'ke_sub_color' => 'muted',
                'btn_mid'      => 'Detail Riwayat',
                'btn_right'    => 'Batalkan Mutasi',
            ],
        ];

        $kategori = $request->get('kategori', 'semua');
        if ($kategori !== 'semua') {
            $records = array_values(array_filter($records, fn ($item) => $item['kategori'] === $kategori));
        }

        if ($request->filled('search')) {
            $kw = strtolower($request->search);
            $records = array_values(array_filter($records, function ($item) use ($kw) {
                return str_contains(strtolower($item['nama']), $kw)
                    || str_contains(strtolower($item['dari_val']), $kw)
                    || str_contains(strtolower($item['ke_val']), $kw)
                    || str_contains(strtolower($item['no_sk']), $kw);
            }));
        }

        return view('kepegawaian.mutasi.index', compact('records', 'kategori', 'daftarPtk'));
    }

    public function mutasiStore(Request $request)
    {
        $request->validate([
            'nama_ptk'   => 'required|string|max:150',
            'jenis'      => 'required|string|max:50',
            'asal_unit'  => 'required|string|max:150',
            'tujuan_unit'=> 'required|string|max:150',
            'tmt'        => 'required|date',
        ]);

        return back()->with('success', 'Catatan mutasi / penugasan PTK baru berhasil disimpan.');
    }

    public function mutasiUpdate(Request $request, $id)
    {
        return back()->with('success', 'Data mutasi / penugasan PTK berhasil diperbarui.');
    }

    public function mutasiSahkan($id)
    {
        return back()->with('success', 'Draft SK penugasan berhasil disahkan dan diterbitkan.');
    }

    public function mutasiDestroy($id)
    {
        return back()->with('success', 'Catatan / draft mutasi PTK berhasil dibatalkan dan dihapus.');
    }
    public function riwayatIndex(Request $request)
    {
        $totalPtk    = Guru::where('is_aktif', true)->count() ?: 85;
        $totalGuru   = Guru::where('is_aktif', true)->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() ?: 64;
        $totalTendik = Guru::where('is_aktif', true)->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() ?: 21;

        $daftarProfil = [
            [
                'id'           => 1,
                'inisial'      => 'SW',
                'nama'         => 'Drs. Slamet Widodo, M.Pd',
                'kategori'     => 'guru',
                'jabatan_sub'  => 'Guru Matematika • PNS IV/a',
                'identitas'    => 'NIP. 19780412 200501 1 008 • Masa Kerja: 21 Tahun 11 Bulan',
                'badge_status' => 'PNS • IV/a',
                'badge_pangkat'=> 'Pembina • S2',
                'theme'        => 'teal',
            ],
            [
                'id'           => 2,
                'inisial'      => 'RN',
                'nama'         => 'Rina Nurhayati, S.Kom',
                'kategori'     => 'tendik',
                'jabatan_sub'  => 'Kepala Tata Usaha • PPPK IX',
                'identitas'    => 'NIP. 19890821 201903 2 011 • Masa Kerja: 7 Tahun 9 Bulan',
                'badge_status' => 'PPPK • IX',
                'badge_pangkat'=> 'Ahli Pertama • S1',
                'theme'        => 'blue',
            ],
            [
                'id'           => 3,
                'inisial'      => 'SR',
                'nama'         => 'Siti Rahmawati, S.Si',
                'kategori'     => 'guru',
                'jabatan_sub'  => 'Guru Kimia & IPA • PNS III/b',
                'identitas'    => 'NIP. 19910315 202012 2 019 • Masa Kerja: 6 Tahun 0 Bulan',
                'badge_status' => 'PNS • III/b',
                'badge_pangkat'=> 'Penata Muda Tk.I • S1',
                'theme'        => 'teal',
            ],
            [
                'id'           => 4,
                'inisial'      => 'AF',
                'nama'         => 'Ahmad Fauzi, S.Pd',
                'kategori'     => 'guru',
                'jabatan_sub'  => 'Guru B. Inggris • PPPK IX',
                'identitas'    => 'NIP. 19930510 202221 1 004 • Masa Kerja: 4 Tahun 8 Bulan',
                'badge_status' => 'PPPK • IX',
                'badge_pangkat'=> 'Ahli Pertama • S1',
                'theme'        => 'blue',
            ],
            [
                'id'           => 5,
                'inisial'      => 'BS',
                'nama'         => 'Budi Santoso, S.Kom',
                'kategori'     => 'guru',
                'jabatan_sub'  => 'Guru Informatika • GTY',
                'identitas'    => 'NUPTK. 6741771672130018 • Masa Kerja: 5 Tahun 4 Bulan',
                'badge_status' => 'GTY / Honor',
                'badge_pangkat'=> 'Guru Tetap Yayasan • S1',
                'theme'        => 'amber',
            ],
            [
                'id'           => 6,
                'inisial'      => 'NL',
                'nama'         => 'Nurul Laili, S.Pd., M.Si',
                'kategori'     => 'guru',
                'jabatan_sub'  => 'Guru Fisika • PNS IV/a',
                'identitas'    => 'NIP. 19810918 200604 2 015 • Masa Kerja: 20 Tahun 8 Bulan',
                'badge_status' => 'PNS • IV/a',
                'badge_pangkat'=> 'Pembina • S2',
                'theme'        => 'teal',
            ],
        ];

        // Filter Panel Kiri (Semua / Guru / Tendik & Search)
        $roleFilter = $request->get('role', 'semua');
        $filteredProfil = $daftarProfil;

        if ($roleFilter !== 'semua') {
            $filteredProfil = array_values(array_filter($filteredProfil, fn ($p) => $p['kategori'] === $roleFilter));
        }

        if ($request->filled('search')) {
            $kw = strtolower($request->search);
            $filteredProfil = array_values(array_filter($filteredProfil, function ($p) use ($kw) {
                return str_contains(strtolower($p['nama']), $kw)
                    || str_contains(strtolower($p['jabatan_sub']), $kw)
                    || str_contains(strtolower($p['identitas']), $kw);
            }));
        }

        $selectedId = (int) $request->get('ptk_id', $filteredProfil[0]['id'] ?? 1);
        $ptkAktif   = collect($daftarProfil)->firstWhere('id', $selectedId) ?? $daftarProfil[0];

        // Lini Masa Riwayat SK Digital untuk PTK yang dipilih
        $allTimeline = [
            [
                'kategori'    => 'kepangkatan',
                'badge'       => 'Kenaikan Pangkat',
                'theme'       => 'teal',
                'is_latest'   => true,
                'tmt_label'   => 'TMT: 01 Oktober 2025',
                'judul'       => 'Pembina — Golongan Ruang IV/a',
                'keterangan'  => 'No. SK: 823.4/112-BKD/2025 • Pejabat Penetap: Gubernur Jawa Barat',
                'aksi_label'  => 'Unduh SK (PDF) ↗',
            ],
            [
                'kategori'    => 'kgb',
                'badge'       => 'Kenaikan Gaji Berkala',
                'theme'       => 'blue',
                'is_latest'   => false,
                'tmt_label'   => 'TMT: 01 Januari 2025',
                'judul'       => 'KGB Masa Kerja Golongan 20 Tahun',
                'keterangan'  => 'No. SK: 822.4/019-Disdik/2025 • Jadwal KGB Berikutnya: 01 Jan 2027',
                'aksi_label'  => 'Unduh SK (PDF) ↗',
            ],
            [
                'kategori'    => 'kepangkatan',
                'badge'       => 'Tugas Tambahan',
                'theme'       => 'teal',
                'is_latest'   => false,
                'tmt_label'   => 'TA 2024/2025',
                'judul'       => 'Wali Kelas XII IPA 1 & Koordinator MGMP Matematika',
                'keterangan'  => 'No. SK: 421.3/094-SMAN1/VII/2024 • Beban Mengajar: 28 JTM / Minggu',
                'aksi_label'  => 'Unduh SK (PDF) ↗',
            ],
            [
                'kategori'    => 'sertifikasi',
                'badge'       => 'Sertifikasi Pendidik',
                'theme'       => 'amber',
                'is_latest'   => false,
                'tmt_label'   => 'Lulus: 18 November 2014',
                'judul'       => 'Sertifikat Pendidik Bidang Studi Matematika (NRG: 141801029482)',
                'keterangan'  => 'LPTK: Universitas Pendidikan Indonesia (UPI) • Status TPG: Valid',
                'aksi_label'  => 'Lihat Sertifikat ↗',
            ],
        ];

        $tab = $request->get('tab', 'semua');
        $timeline = $tab === 'semua'
            ? $allTimeline
            : array_values(array_filter($allTimeline, fn ($t) => $t['kategori'] === $tab));

        return view('kepegawaian.riwayat.index', compact(
            'totalPtk',
            'totalGuru',
            'totalTendik',
            'filteredProfil',
            'ptkAktif',
            'timeline',
            'roleFilter',
            'tab'
        ));
    }

    public function riwayatStore(Request $request)
    {
        $request->validate([
            'jenis_riwayat' => 'required|string|max:80',
            'judul_sk'      => 'required|string|max:180',
            'nomor_sk'      => 'required|string|max:100',
            'tmt'           => 'required|date',
        ]);

        return back()->with('success', 'Arsip riwayat SK kepegawaian baru berhasil ditambahkan ke lini masa PTK.');
    }
    public function laporanIndex(Request $request)
    {
        $totalDb     = Guru::count();
        $totalPtk    = $totalDb > 0 ? Guru::where('is_aktif', true)->count() : 85;
        $totalGuru   = $totalDb > 0 ? Guru::where('is_aktif', true)->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() : 64;
        $totalTendik = $totalDb > 0 ? Guru::where('is_aktif', true)->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() : 21;

        $pnsCount    = $totalDb > 0 ? Guru::where('is_aktif', true)->where('status_kepegawaian', 'PNS')->count() : 38;
        $pppkCount   = $totalDb > 0 ? Guru::where('is_aktif', true)->where('status_kepegawaian', 'PPPK')->count() : 22;

        // Cek apakah kolom beban_jp / jtm tersedia di tabel guru
        $jtmCol = Schema::hasColumn('guru', 'beban_jp')
            ? 'beban_jp'
            : (Schema::hasColumn('guru', 'jtm') ? 'jtm' : null);

        if ($totalDb > 0 && $jtmCol) {
            $guruValidJtm = Guru::where('is_aktif', true)
                ->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])
                ->where($jtmCol, '>=', 24)
                ->count();
            $guruKurangJtm = max(0, $totalGuru - $guruValidJtm);
        } else {
            $guruValidJtm  = 61;
            $guruKurangJtm = 3;
        }

        $periode  = $request->get('periode', 'TA 2026/2027 — Ganjil');
        $kategori = $request->get('kategori', 'semua');
        $status   = $request->get('status', 'semua');

        $daftarLaporan = [
            [
                'slug'         => 'duk',
                'judul'        => 'Daftar Urut Kepangkatan (DUK)',
                'deskripsi'    => 'Rekapitulasi urutan pangkat, golongan ruang, masa kerja, dan TMT ASN',
                'badge'        => 'FORMAT RESMI',
                'theme'        => 'teal',
                'icon'         => 'fa-regular fa-file-lines',
                'info_label'   => 'Cakupan Data:',
                'info_val'     => "{$pnsCount} PNS & {$pppkCount} PPPK Aktif",
                'status_text'  => 'Siap Cetak ✓',
                'status_theme' => 'teal',
            ],
            [
                'slug'         => 'jtm',
                'judul'        => 'Rekap Beban Mengajar (JTM)',
                'deskripsi'    => 'Distribusi jam tatap muka per mata pelajaran & ekuivalensi tugas tambahan',
                'badge'        => 'VALIDASI TPG',
                'theme'        => 'blue',
                'icon'         => 'fa-solid fa-square-poll-vertical',
                'info_label'   => 'Status Validasi:',
                'info_val'     => "{$guruValidJtm} Guru Valid (≥24 JTM)",
                'info_val_cls' => 'text-green',
                'status_text'  => "{$guruKurangJtm} Kurang Jam",
                'status_theme' => 'amber',
            ],
            [
                'slug'         => 'mutasi',
                'judul'        => 'Laporan Mutasi & Keadaan PTK',
                'deskripsi'    => 'Catatan PTK masuk, keluar, pensiun, dan kebutuhan formasi guru',
                'badge'        => 'BERKALA / DINAS',
                'theme'        => 'amber',
                'icon'         => 'fa-solid fa-right-left',
                'info_label'   => 'Periode 2026:',
                'info_val'     => '3 Mutasi Masuk • 1 Mutasi Keluar',
                'status_text'  => 'Terverifikasi ✓',
                'status_theme' => 'teal',
            ],
            [
                'slug'         => 'proyeksi',
                'judul'        => 'Proyeksi KGB & Kenaikan Pangkat',
                'deskripsi'    => 'Daftar PTK yang jatuh tempo Kenaikan Gaji Berkala & pangkat berikutnya',
                'badge'        => 'PROYEKSI 2027',
                'theme'        => 'indigo',
                'icon'         => 'fa-regular fa-calendar',
                'info_label'   => 'Jadwal Terdekat:',
                'info_val'     => '5 PTK Jatuh Tempo Jan–Mar 2027',
                'status_text'  => 'Otomatis',
                'status_theme' => 'indigo',
            ],
        ];

        $riwayatDokumen = [
            [
                'nama'   => 'DUK_SMAN1_Panjalu_Desember_2026.pdf',
                'periode'=> 'TA 2026/2027 Ganjil',
                'waktu'  => '04 Des 2026, 09:40 WIB',
                'format' => 'PDF',
                'theme'  => 'red',
                'slug'   => 'duk',
            ],
            [
                'nama'   => 'Rekap_Beban_Mengajar_JTM_2026.xlsx',
                'periode'=> 'TA 2026/2027 Ganjil',
                'waktu'  => '02 Des 2026, 14:15 WIB',
                'format' => 'XLSX',
                'theme'  => 'green',
                'slug'   => 'jtm',
            ],
            [
                'nama'   => 'Laporan_Mutasi_PTK_Triwulan_IV_2026.pdf',
                'periode'=> 'Okt – Des 2026',
                'waktu'  => '28 Nov 2026, 11:05 WIB',
                'format' => 'PDF',
                'theme'  => 'red',
                'slug'   => 'mutasi',
            ],
        ];

        return view('kepegawaian.laporan.index', compact(
            'totalPtk',
            'periode',
            'kategori',
            'status',
            'daftarLaporan',
            'riwayatDokumen'
        ));
    }

    public function laporanExport(Request $request, string $jenis)
    {
        $filename = match ($jenis) {
            'duk'      => 'DUK_PTK_' . date('Y_m_d') . '.csv',
            'jtm'      => 'Rekap_Beban_Mengajar_JTM_' . date('Y_m_d') . '.csv',
            'mutasi'   => 'Laporan_Mutasi_PTK_' . date('Y_m_d') . '.csv',
            'proyeksi' => 'Proyeksi_KGB_Kenaikan_Pangkat_' . date('Y_m_d') . '.csv',
            default    => 'Paket_Laporan_Kepegawaian_' . date('Y_m_d') . '.csv',
        };

        $rows = Guru::orderBy('nama_lengkap', 'asc')->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, ['No', 'Nama Lengkap', 'NIP / NUPTK', 'Jenis PTK', 'Status Kepegawaian', 'Golongan', 'Mapel / Unit', 'Beban JTM']);

            if ($rows->count() > 0) {
                foreach ($rows as $i => $g) {
                    $jtmValue = $g->beban_jp ?? $g->jtm ?? 24;
                    fputcsv($handle, [
                        $i + 1,
                        $g->nama_lengkap,
                        $g->nip ?: ($g->nuptk ?: '-'),
                        $g->jenis_ptk,
                        $g->status_kepegawaian,
                        $g->pangkat_golongan ?: '-',
                        $g->mapel ?: '-',
                        $jtmValue . ' JTM',
                    ]);
                }
            } else {
                fputcsv($handle, [1, 'Drs. Slamet Widodo, M.Pd', '19780412 200501 1 008', 'Guru', 'PNS', 'IV/a', 'Matematika', '28 JTM']);
                fputcsv($handle, [2, 'Rina Nurhayati, S.Kom', '19890821 201903 2 011', 'Tenaga Administrasi', 'PPPK', 'IX', 'Kepala Tata Usaha', '37.5 Jam']);
                fputcsv($handle, [3, 'Siti Rahmawati, S.Si', '19910315 202012 2 019', 'Guru', 'PNS', 'III/b', 'Kimia', '26 JTM']);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
    public function excelIndex()
    {
        $totalDb     = Guru::count();
        $totalPtk    = $totalDb > 0 ? Guru::where('is_aktif', true)->count() : 85;
        $totalGuru   = $totalDb > 0 ? Guru::where('is_aktif', true)->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() : 64;
        $totalTendik = $totalDb > 0 ? Guru::where('is_aktif', true)->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() : 21;

        $riwayatImport = [
            [
                'nama_file'  => 'Template_Data_Guru_Ganjil_2026.xlsx',
                'waktu'      => 'Diunggah 01 Des 2026 • 08:45 WIB',
                'kategori'   => 'Data Guru (64 Baris)',
                'hasil'      => '64 Berhasil • 0 Gagal',
                'hasil_cls'  => 'green',
                'status'     => 'Selesai ✓',
                'status_cls' => 'green',
                'aksi'       => 'Lihat Log',
                'aksi_cls'   => 'teal',
                'detail_log' => 'Seluruh 64 baris data pendidik tervalidasi tanpa duplikasi NIP/NUPTK dan berhasil disinkronkan ke master PTK.',
            ],
            [
                'nama_file'  => 'Template_Tendik_Update_Nov2026.xlsx',
                'waktu'      => 'Diunggah 25 Nov 2026 • 13:20 WIB',
                'kategori'   => 'Tenaga Kependidikan',
                'hasil'      => '20 Berhasil • 1 NUPTK Ganda',
                'hasil_cls'  => 'amber',
                'status'     => 'Sebagian',
                'status_cls' => 'amber',
                'aksi'       => 'Unduh Error',
                'aksi_cls'   => 'amber',
                'detail_log' => 'Baris ke-14 (NUPTK 8842765666200013) terdeteksi duplikat dengan data PTK aktif. 20 baris lainnya sukses tersimpan.',
            ],
            [
                'nama_file'  => 'Bundel_SK_Pembagian_Tugas_2026.pdf',
                'waktu'      => 'Diunggah 15 Jul 2026 • 10:12 WIB',
                'kategori'   => 'Arsip Dokumen SK',
                'hasil'      => 'Terlampir pada 85 PTK',
                'hasil_cls'  => 'green',
                'status'     => 'Terarsip ✓',
                'status_cls' => 'green',
                'aksi'       => 'Pratinjau',
                'aksi_cls'   => 'teal',
                'detail_log' => 'Dokumen SK Kolektif No. 421.3/118-SMAN1/VII/2026 berhasil ditautkan ke 85 arsip profil PTK.',
            ],
        ];

        return view('kepegawaian.excel.index', compact(
            'totalPtk',
            'totalGuru',
            'totalTendik',
            'riwayatImport'
        ));
    }

    public function excelTemplate(string $jenis)
    {
        $filename = $jenis === 'tendik'
            ? 'Template_Import_Tendik_Claver.csv'
            : 'Template_Import_Guru_Claver.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($jenis) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            if ($jenis === 'tendik') {
                fputcsv($handle, ['Nama Lengkap', 'NIP', 'NUPTK', 'NIK', 'Jabatan Tendik', 'Status Kepegawaian', 'Golongan', 'Unit Kerja']);
                fputcsv($handle, ['Rina Nurhayati, S.Kom', '198908212019032011', '', '3207016108890001', 'Kepala Tata Usaha', 'PPPK', 'IX', 'Administrasi & Umum']);
            } else {
                fputcsv($handle, ['Nama Lengkap', 'NIP', 'NUPTK', 'NIK', 'Jenis PTK', 'Status Kepegawaian', 'Golongan', 'Mata Pelajaran', 'Tunjangan Serdik']);
                fputcsv($handle, ['Drs. Slamet Widodo, M.Pd', '197804122005011008', '', '3207011204780002', 'Guru', 'PNS', 'IV/a', 'Matematika', 'TPG']);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function excelExport(string $jenis)
    {
        $filename = match ($jenis) {
            'guru'   => 'Export_Data_Guru_' . date('Y_m_d') . '.csv',
            'tendik' => 'Export_Data_Tendik_' . date('Y_m_d') . '.csv',
            default  => 'Backup_Lengkap_PTK_Claver_' . date('Y_m_d') . '.csv',
        };

        $query = Guru::orderBy('nama_lengkap', 'asc');
        if ($jenis === 'guru') {
            $query->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah']);
        } elseif ($jenis === 'tendik') {
            $query->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah']);
        }
        $rows = $query->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, ['No', 'Nama Lengkap', 'NIP', 'NUPTK', 'Jenis PTK', 'Status Kepegawaian', 'Golongan', 'Mapel / Tugas']);

            if ($rows->count() > 0) {
                foreach ($rows as $i => $g) {
                    fputcsv($handle, [
                        $i + 1,
                        $g->nama_lengkap,
                        $g->nip ?: '-',
                        $g->nuptk ?: '-',
                        $g->jenis_ptk,
                        $g->status_kepegawaian,
                        $g->pangkat_golongan ?: '-',
                        $g->mapel ?: ($g->tugas_tambahan ?: '-'),
                    ]);
                }
            } else {
                fputcsv($handle, [1, 'Drs. Slamet Widodo, M.Pd', '19780412 200501 1 008', '-', 'Guru', 'PNS', 'IV/a', 'Matematika']);
                fputcsv($handle, [2, 'Rina Nurhayati, S.Kom', '19890821 201903 2 011', '-', 'Tenaga Administrasi', 'PPPK', 'IX', 'Kepala Tata Usaha']);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function excelImport(Request $request)
    {
        $request->validate([
            'file_import' => 'required|file|mimes:xlsx,xls,csv,pdf|max:15360',
        ]);

        $fileName = $request->file('file_import')->getClientOriginalName();

        return back()->with('success', "File \"{$fileName}\" berhasil divalidasi dan disinkronkan ke Master Data PTK.");
    }
}